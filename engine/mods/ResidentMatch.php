<?php
declare(strict_types=1);

/**
 * LMCodes: residents worth the walk: who of them would give this player a real fight, told in the attack page's own words
 * before anybody spends the energy, and what a resident's profile says about how they fight. Everything here only reads.
 */
const MCC_MATCH_ASK = [16, 8];             // residents weighed up for one list, in this city and in the others...
const MCC_MATCH_SHOW = 6;                  // ...the most of them it shows...
const MCC_MATCH_FEW = 3;                   // ...and with fewer real fights than this, foregone ones make up the number
const MCC_MATCH_REAL = [0.5, 2.2];         // a real fight: neither of the two lines at the ends of fight_read()
const MCC_MATCH_LATELY = 3;                // fights a profile remembers

/**
 * Residents near this player's level who could be fought now, as they are found: on their feet, in another gang, in a city the player is let into,
 * and nobody whose whereabouts are not told. This city first, then the others; in each, first those whose strength, agility and guard come to about
 * what the player's do, since somebody behind for their level is better served by that than by the nearest level. Too strong counts as further off than too weak. Within an eighth or so it is
 * whoever is up, and then the day decides: the list is another one tomorrow, and the same one on the next look. One query.
 */
function resident_match_pool(array $me): array
{
    global $db;
    global $set;
    [$from, $to] = resident_near_levels((int)$me['level']);
    $now = time();
    $some = intdiv((int)($set['resident_target'] ?? 0), 2500);           // of a throng, one in so many in the other cities, another share of them each day: all of them would be thousands to weigh up for eight places
    $over = 'LN(GREATEST(1, `s`.`strength` + `s`.`agility` + `s`.`guard`) / GREATEST(1, `m`.`strength` + `m`.`agility` + `m`.`guard`))';
    // the nearest first, and only then who of them is hiding or away: that is half a dozen questions about each
    $half = fn (int $here, int $most): string => "(SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`location`, `one`.`wins`, `one`.`losses`, `one`.`cityname`, {$here} AS `here`, `one`.`apart`, `one`.`up`, `one`.`turn`
        FROM (SELECT `u`.`userid`, `r`.`wins`, `r`.`losses`, `c`.`cityname`, FLOOR(GREATEST(8 * {$over}, -4 * {$over})) AS `apart`, " . resident_awake_sql('r') . ' AS `up`, CRC32(CONCAT(`u`.`userid`, ?)) AS `turn`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 INNER JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location`
            INNER JOIN `userstats` AS `s` ON `s`.`userid` = `u`.`userid` INNER JOIN `userstats` AS `m` ON `m`.`userid` = ?
        WHERE `u`.`user_level` = 0 AND `u`.`level` BETWEEN ? AND ? AND ' . ($here ? '`u`.`location` = ?' : '`u`.`location` <> ? AND `c`.`cityminlevel` <= ' . (int)$me['level']) . ' AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`hp` >= 5 AND `u`.`hp` * 2 >= `u`.`maxhp`
            ' . ($here || $some < 2 ? '' : "AND MOD(`u`.`userid`, {$some}) = " . (int)date('z') % $some) . ' AND (`u`.`gang` = 0 OR `u`.`gang` <> ?)
        ORDER BY `apart`, `up` DESC, `turn`, `u`.`userid` LIMIT ' . ($most * 6 + 60) . ') AS `one` INNER JOIN `users` AS `u` ON `u`.`userid` = `one`.`userid` WHERE NOT (' . seek_unseen_sql('u', $now) . ' OR ' . seek_away_sql('u', $now) . ")
        ORDER BY `apart`, `up` DESC, `turn`, `u`.`userid` LIMIT {$most})";
    $with = [(int)date('G'), date('/Y-m-d'), (int)$me['userid'], $from, $to, (int)$me['location'], (int)$me['gang']];
    return $db->all($half(1, MCC_MATCH_ASK[0]) . ' UNION ALL ' . $half(0, MCC_MATCH_ASK[1]) . ' ORDER BY `here` DESC, `apart`, `up` DESC, `turn`, `userid`', [...$with, ...$with]);
}

/** Which of these to show, in the order they came. $even: how each would go, by number; 1 is an even fight, more is the player's. When there are too few real fights, the least foregone of the others make it up to MCC_MATCH_FEW, those in $far last: nobody should take a train to a beating. */
function resident_match_pick(array $even, array $far = []): array
{
    [$real, $rest] = [[], []];
    foreach ($even as $id => $r) {
        $r >= MCC_MATCH_REAL[0] && $r < MCC_MATCH_REAL[1] ? $real[] = $id : $rest[$id] = abs(log(max(0.000001, $r))) + (in_array($id, $far, true) ? 1000 : 0);
    }
    asort($rest);
    return array_slice([...$real, ...array_slice(array_keys($rest), 0, max(0, MCC_MATCH_FEW - count($real)))], 0, MCC_MATCH_SHOW);
}

/**
 * Up to MCC_MATCH_SHOW of them, with 'kit' (fight_fighters()) and 'read' (fight_read()). Who is on the list goes by the player at full health, so that it stays
 * put while they mend; what is said goes by how they are now. Nobody's skills or the weather are counted, on either side: that would be a dozen
 * queries more, and the attack page has them. Five queries.
 */
function resident_matches(array $me): array
{
    $pool = array_column(resident_match_pool($me), null, 'userid');
    if (!$pool) {
        return [];
    }
    $ids = [(int)$me['userid'], ...array_map('intval', array_keys($pool))];
    $who = fight_fighters($ids, false, $ids);
    $mine = $who[(int)$me['userid']];
    $even = [];
    foreach (array_intersect_key($pool, $who) as $id => $r) {
        $even[$id] = $mine['kit']['max'] / fight_worth($who[$id]['kit'], $mine['kit']) / ((int)$who[$id]['hp'] / fight_worth($mine['kit'], $who[$id]['kit']));
    }
    return array_map(fn (int $id): array => $pool[$id] + ['kit' => $who[$id]['kit'], 'read' => fight_read($mine['kit'], $who[$id]['kit'], max(1, (int)$mine['hp']), (int)$who[$id]['hp'])], resident_match_pick($even, array_keys(array_filter($pool, fn (array $r): bool => (int)$r['here'] === 0))));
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

/** Under the list of targets: somebody to fight, for whoever has nobody in mind. */
function resident_match_list(array $me): string
{
    $rows = resident_matches($me);
    $more = "<a href='" . e(resident_near_url((int)$me['level'])) . "'>Residents near your level, in every city</a>";
    if (!$rows) {
        return "<p class='quiet' id='near'>No resident near your level is on their feet just now. {$more}.</p>";
    }
    people_prime(array_column($rows, 'userid'));
    $out = "<section class='tg-near' id='near'><h4>Residents worth the walk</h4><p class='quiet'>Played by the computer, near your level, and they hit back. The first " . (['none', 'one', 'two', 'three'][MCC_RESIDENT_LESSONS] ?? MCC_RESIDENT_LESSONS) . " you beat in a day teach you in full, and the rest hardly anything. {$more}.</p><ul class='people'>";
    foreach ($rows as $r) {
        $here = (int)$r['location'] === (int)$me['location'];
        $has = resident_match_kit($r['kit']);
        $fought = (int)$r['wins'] + (int)$r['losses'] > 0 ? number_format((int)$r['wins']) . ' won, ' . number_format((int)$r['losses']) . ' lost' : 'No fights yet';
        $out .= people_row($r, "<b class='t-{$r['read'][1]}'>{$r['read'][0]}.</b> Level {$r['level']}. {$fought}. " . ($has === '' ? 'Bare hands' : $has) . '.',
            $here ? "<a class='btn ghost' href='attack.php?ID={$r['userid']}'>Attack</a>" : "<small>In</small> <a href='monorail.php'>" . text_show($r['cityname']) . '</a>');
    }
    return $out . '</ul></section>';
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
