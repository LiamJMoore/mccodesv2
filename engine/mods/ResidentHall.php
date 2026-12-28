<?php
declare(strict_types=1);

/**
 * LMCodes: residents at City Hall: who of them stands, how the rest vote, and what one does in the office. The count is in HallCampaign.php, the
 * government in HallTable.php, the words in engine/hall/parties.php and stump.php.
 *
 * STANDING. Each party puts up one name in a city. It goes to whoever lives there, is in town and free, can pay the deposit, meets the players' rules (hall_stand)
 * and wants it most: drive (resident_drive), clout, and the luck of the week. Somebody proud or hot-headed whom their party passed over may stand alone, and split the vote.
 * They pay the players' deposit from their own pocket and lose it as players do.
 *
 * CAMPAIGNING. They go round the crowds every few hours, if they are up, in town, and not in a cell or a ward: so somebody who puts a candidate in hospital has done
 * something about the election. Most weeks that comes to about 25 points with the crowd that is theirs. A player can do 56.
 *
 * VOTING. Everybody who lives in the city, in one statement for each city (hall_poll_city): what the policy means to their trade and temper, their own party, somebody
 * from their gang, one of their own great house or a house of kin, and never mind one it has a feud with (great_sides()), whoever sits in the same chapel (faith_sides()), the way the wind blows for a party this week, whoever pays their wages, how they get on with a player who is standing, a candidate's name in the city and how they behaved in the office, never their rival, gladly their rival's rival, and a mood of their own.
 * More of them make up their minds each day. It is counted afresh about four times a day until Monday.
 *
 * IN OFFICE. One look at each Don every hour or so (hall_resident_rule): a cut that suits party and temper, a public work when the fund has it, a promise kept or, by temper, broken
 * in midweek. There may be a scandal. All of it goes through the functions behind the Don's desk on cityhall.php, with the same limits.
 *
 * WHY PLAYERS DO NOT LOSE BY IT. The whole bloc counts one player's vote (HallCampaign.php), so a player with their own vote and two crowds takes any city from
 * any resident, and where several players vote they decide it. Residents sign no petition against a player, and their Dons can do nothing a player's could not. Money: a
 * lost deposit goes to the city fund, which buys works and city projects, and no player can take a dollar out of it.
 *
 * The limits here are for the host's sake: one city, or four Dons, in one step, and each step is a few short statements.
 */
const MCC_HALL_R_DRIVE = 70;               // nobody below this wants the office
const MCC_HALL_R_LOOK = 60;                // of those who do, how many are looked at for one city's nominations, those who want it most first
const MCC_HALL_R_ALONE = 90;               // a proud or hot-headed one above this stands without a party
const MCC_HALL_R_AT_ONCE = 2;              // posters in one step
const MCC_HALL_R_TURNOUT = [15, 10];       // in a hundred: who has voted on the first day, and how many more each day after that
const MCC_HALL_R_NAMES = 30;               // players' names a resident will read on one ballot, those who have done most for the crowds first
const MCC_HALL_R_DONS = 4;                 // Dons looked at in one step

function hall_stump(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/hall/stump.php';
}

/** resident_drive() in SQL. */
const MCC_HALL_DRIVE_SQL = "(1 + (CRC32(CONCAT('drive/', `r`.`userid`)) & 0x3fffffff) % 100)";

/** What a resident of this trade and temper makes of a policy, about -5 to 7. */
function resident_likes(string $policy, string $trade, string $temper): int
{
    $l = hall_politics()['likes'][$policy] ?? [];
    return ($l[$trade] ?? 0) + ($l[$temper] ?? 0);
}

/** The policy they would run: of the two their party puts forward the one that suits them, or, alone, whichever they like best. */
function resident_policy(int $id, string $trade, string $temper, string $party, string $not = ''): string
{
    $can = array_diff(hall_party($party)['runs'] ?: array_keys(MCC_HALL_POLICIES), [$not]);
    $best = '';
    $most = -INF;
    foreach ($can as $policy) {
        $n = resident_likes($policy, $trade, $temper) + (crc32("policy/{$id}/{$policy}") % 30) / 10;
        if ($n > $most) {
            [$best, $most] = [$policy, $n];
        }
    }
    return $best;
}

/** A line for the poster that is not up anywhere yet this week, or at least not on the same wall. */
function resident_pledge(string $policy, string $trade, string $week, int $city): string
{
    global $db;
    $w = hall_stump();
    $all = [...$w['says'][$policy], ...$w['trades'][$trade] ?? []];
    $up = $db->all('SELECT `pledge`, `city` FROM `v4_hall_candidates` WHERE `week` = ?', [$week]);
    $can = array_diff($all, array_column($up, 'pledge')) ?: array_diff($all, array_column(array_filter($up, fn (array $c): bool => (int)$c['city'] === $city), 'pledge')) ?: $all;
    return $can[array_rand($can)];
}

/* ---- standing ---- */

/** The city whose turn it is, for a step that goes round them: $m[$key] is where it has got to. */
function hall_next_city(array &$m, string $key): int
{
    global $db;
    $city = $db->value('SELECT `cityid` FROM `cities` WHERE `cityid` > ? ORDER BY `cityid` LIMIT 1', [(int)($m[$key] ?? 0)]) ?? $db->value('SELECT MIN(`cityid`) FROM `cities`', [], 0);
    return $m[$key] = (int)$city;
}

/** Those in a city who would stand for next week, whoever wants it most first: rows of users with trade, temper, wants. One query, on the city's residents. */
function hall_hopefuls(int $city, string $week): array
{
    global $db;
    return $db->all('SELECT `u`.*, `r`.`trade`, `r`.`temper`, `r`.`starts`, ' . MCC_HALL_DRIVE_SQL . ' AS `drive`, ' . MCC_HALL_DRIVE_SQL . " + 12 * LOG10(1 + COALESCE(`s`.`clout`, 0)) + CRC32(CONCAT('luck/', ?, '/', `r`.`userid`)) % 30 AS `wants`
        FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid`
        WHERE `r`.`state` = 1 AND `r`.`home` = ? AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND `u`.`level` >= ? AND `u`.`money` >= ? AND " . MCC_HALL_DRIVE_SQL . ' >= ?
            AND NOT EXISTS (SELECT 1 FROM `v4_hall_candidates` AS `c` WHERE `c`.`week` = ? AND `c`.`userid` = `r`.`userid`)
        ORDER BY `wants` DESC, `r`.`userid` LIMIT ' . MCC_HALL_R_LOOK, [$week, $city, $city, MCC_HALL_STAND_LEVEL, MCC_HALL_DEPOSIT, MCC_HALL_R_DRIVE, $week]);
}

/** The parties of one city choose who stands, as far as they have not yet: at most MCC_HALL_R_AT_ONCE posters go up. Returns who, [userid => party]. */
function hall_nominate(int $city, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $week = hall_ahead($city, $now);
    if (!hall_has_residents($week) || !hall_posters_open($now, $city)) {
        return [];
    }
    $up = array_column($db->all('SELECT `c`.`party` FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` WHERE `c`.`week` = ? AND `c`.`city` = ?', [$week, $city]), 'party');
    if (count($up) > count(hall_parties())) {
        return [];
    }
    $out = $passed = [];
    foreach (hall_hopefuls($city, $week) as $u) {
        if (count($out) >= MCC_HALL_R_AT_ONCE) {
            break;
        }
        $party = resident_party((string)$u['trade'], (string)$u['temper']);
        if (in_array($party, $up, true)) {
            if (in_array('', $up, true) || $passed || (int)$u['drive'] < MCC_HALL_R_ALONE || !in_array($u['temper'], ['proud', 'hot'], true)) {
                continue;
            }
            $passed[] = [(int)$u['userid'], $party];                    // one a city: they had wanted it, and somebody else has it
            $party = '';
        }
        $id = (int)$u['userid'];
        $policy = resident_policy($id, (string)$u['trade'], (string)$u['temper'], $party);
        $pledge = resident_pledge($policy, (string)$u['trade'], $week, $city);
        $user = array_diff_key($u, array_flip(['trade', 'temper', 'starts', 'drive', 'wants']));
        if (resident_as($user, fn (): ?string => hall_stand($id, $pledge, $policy, $now, $party)) !== null) {
            continue;
        }
        $up[] = $party;
        $out[$id] = $party;
        power_note('hall', 'stands', "{$u['username']} is standing for Don of " . city_name($city) . ($party !== '' ? ', for ' . lcfirst(hall_party($party)['name']) : ', against their own party, ' . lcfirst(hall_party($passed[0][1])['name'])) . '. The policy: ' . MCC_HALL_POLICIES[$policy]['name'] . '.', ['city' => $city, 'who' => $id]);
    }
    return $out;
}

/** Every resident on a ballot who is up, in town and free goes round one crowd. One query, and one to write it down. $week: next week's, or the key of an election that was called. Returns how many did. */
function hall_canvass(?int $now = null, ?string $week = null): int
{
    global $db;
    $now ??= time();
    $week ??= hall_next_week($now);
    if (!hall_has_residents($week)) {
        return 0;
    }
    $did = [];
    foreach ($db->all('SELECT `c`.`userid`, `c`.`city`, `r`.`trade`, `r`.`starts` FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid`
        WHERE `c`.`week` = ? AND `r`.`state` = 1 AND `u`.`location` = `c`.`city` AND `u`.`hospital` = 0 AND `u`.`jail` = 0', [$week]) as $c) {
        $crowds = array_keys(hall_crowds((int)$c['city']));
        if (!$crowds || ($week[0] !== 'S' && !resident_awake((int)$c['starts'], $now))) {        // nobody sleeps through an election that takes an hour
            continue;
        }
        $own = array_values(array_intersect(hall_politics()['crowds'][$c['trade']] ?? [], $crowds))[0] ?? $crowds[0];
        $did[] = [(int)$c['city'], random_int(1, 2) === 1 ? $own : $crowds[array_rand($crowds)], (int)$c['userid'], random_int(1, resident_drive((int)$c['userid']) >= 90 ? 4 : 3)];
    }
    hall_favour_add($week, $did, $now);
    return count($did);
}

/* ---- voting ---- */

/** A number for each trade or temper, as SQL: only whole numbers and our own words go in. */
function hall_case_sql(string $column, array $of): string
{
    $o = '';
    foreach (array_filter($of) as $key => $n) {
        $o .= " WHEN '" . preg_replace('/[^a-z]/', '', (string)$key) . "' THEN " . (int)$n;
    }
    return $o === '' ? '0' : "(CASE {$column}{$o} ELSE 0 END)";
}

/**
 * How everybody who lives in a city would vote, as they feel today, counted by the database in one statement and written down as one line for each name. $days: how much of the week has gone.
 * What each of them makes of each name is a sum of small whole numbers, so whoever they vote for they have reasons. Returns [candidate => votes]; 0 is nobody.
 */
function hall_poll_city(int $city, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $week = hall_ahead($city, $now);
    if (!hall_has_residents($week)) {
        return [];
    }
    $race = hall_race($city, 0, $now);
    $done = [];
    foreach ($race['crowds'] as $c) {
        foreach ($c['points'] as $key => $n) {
            $done[$key] = ($done[$key] ?? 0) + $n;
        }
    }
    $names = $race['posters'];
    uasort($names, fn (array $a, array $b): int => [$b['resident'] || $b['soul'] !== '', $done[$b['key']] ?? 0] <=> [$a['resident'] || $a['soul'] !== '', $done[$a['key']] ?? 0]);
    $names = array_slice($names, 0, MCC_HALL_R_NAMES + count(array_filter($names, fn (array $p): bool => $p['resident'] || $p['soul'] !== '')), true);
    uasort($names, fn (array $a, array $b): int => [$a['resident'] || $a['ai'], $a['soul'] !== '', $a['key']] <=> [$b['resident'] || $b['ai'], $b['soul'] !== '', $b['key']]);              // and somebody who likes two of them as much votes for the player
    $ids = array_values(array_filter(array_map(fn (array $p): int => (int)$p['userid'], $names)));
    $known = $joins = [];
    $lately = turf_week($now - 28 * 86400);
    foreach ($ids ? $db->all('SELECT `u`.`userid`, `u`.`gang`, `r`.`rival`, `s`.`clout`, (SELECT GROUP_CONCAT(`f`.`id`) FROM `v4_firms` AS `f` WHERE `f`.`owner` = `u`.`userid`) AS `firms`,
            (SELECT COUNT(*) FROM `v4_hall_terms` AS `t` WHERE `t`.`userid` = `u`.`userid` AND `t`.`city` = ? AND `t`.`week` > ?) AS `terms`, (SELECT COALESCE(SUM(`x`.`ousted` > 0 OR `x`.`policy` <> `x`.`promise`), 0) FROM `v4_hall_terms` AS `x` WHERE `x`.`userid` = `u`.`userid` AND `x`.`week` > ?) AS `broke`
        FROM `users` AS `u` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` WHERE `u`.`userid` IN (' . implode(', ', array_fill(0, count($ids), '?')) . ')', [$city, $lately, $lately, ...$ids]) : [] as $k) {
        $known[(int)$k['userid']] = $k;
    }
    // a party that has governed wears thin, by one for each of the last four weeks it led
    $tired = array_column($db->all('SELECT `party`, COUNT(DISTINCT `week`) AS `n` FROM `v4_hall_gov` WHERE `week` > ? AND `formed` > 0 GROUP BY `party`', [$lately]), 'n', 'party');
    $sides = great_sides($ids);                          // engine/mods/ResidentHouses.php
    if ($sides) {
        $joins[] = 'LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid`';
    }
    $pews = faith_sides($ids, (bool)array_filter($names, fn (array $p): bool => !$p['resident'] && $p['soul'] === ''));      // engine/mods/FaithChapels.php: nothing of it with a player on the ballot
    if ($pews) {
        $joins[] = 'LEFT JOIN `v4_believers` AS `fb` ON `fb`.`userid` = `r`.`userid`';
    }
    $folk = array_column(hall_words()['folk'], 'n');
    $folk = array_combine(array_keys(hall_words()['folk']), $folk);
    $trades = array_keys(resident_words()['trades']);
    $tempers = array_keys(resident_words()['tempers']);
    $sums = [];
    $i = 0;
    foreach ($names as $key => $p) {
        $id = (int)$p['userid'];
        $k = $known[$id] ?? ['gang' => 0, 'rival' => 0, 'clout' => 0, 'firms' => null, 'terms' => 0, 'broke' => 0];
        $l = hall_politics()['likes'][$p['policy']] ?? [];
        // what everybody makes of them: their name, what they have done for the crowds since Monday, and the last four weeks: one term in the office is a recommendation, the third is a reason
        // to try somebody else, and a promise broken anywhere is remembered
        $sum = [(int)min(5, round(2 * log10(1 + (int)$k['clout']))) + min(5, intdiv($done[$key] ?? 0, 12)) + [0, 1, 0, -2, -4][min(4, (int)$k['terms'])] - 2 * min(2, (int)$k['broke']),
            hall_case_sql('`r`.`trade`', array_intersect_key($l, array_flip($trades))), hall_case_sql('`r`.`temper`', array_intersect_key($l, array_flip($tempers)))];
        $party = (string)($p['party'] ?? '');
        if ($party !== '') {                                             // one of their own
            $ours = [];
            foreach ($trades as $trade) {
                $is = array_filter($tempers, fn (string $t): bool => resident_party($trade, $t) === $party);
                $is ? $ours[] = "(`r`.`trade` = '{$trade}'" . (count($is) < count($tempers) ? " AND `r`.`temper` IN ('" . implode("', '", $is) . "')" : '') . ')' : null;
            }
            $sum[] = ($ours ? '4 * (' . implode(' OR ', $ours) . ')' : '0') . ' + ' . (crc32("wind/{$week}/{$party}") % 4 + crc32("lean/{$city}/{$party}") % 3) . ' - ' . min(4, (int)($tired[$party] ?? 0));            // the way the wind blows this week, and what this city has always been like
        }
        if ($id > 0) {
            $sum[] = "50 * (`r`.`userid` = {$id}) - 12 * (`r`.`rival` = {$id})" . ((int)$k['rival'] > 0 ? ' + 4 * (`r`.`rival` = ' . (int)$k['rival'] . ')' : '');
            if ((int)$k['gang'] > 0) {
                $sum[] = '8 * (`u`.`gang` = ' . (int)$k['gang'] . ')';
            }
            if (isset($sides[$id])) {                                    // family, and those the family does not speak to
                $sum[] = $sides[$id];
            }
            if (isset($pews[$id])) {                                     // somebody from the same pew, or from across the road
                $sum[] = $pews[$id];
            }
            if ($k['firms'] !== null) {                                  // whoever pays the wages
                $sum[] = '6 * COALESCE(`j`.`firm` IN (' . implode(', ', array_map(intval(...), explode(',', (string)$k['firms']))) . '), 0)';
            }
            if ($p['resident'] && ($gate = string_votes($id, $now))) {   // what they said to people from a city that was under water
                $sum[] = hall_case_sql('`r`.`temper`', $gate);
            }
            if ($p['resident'] && ($ran = act_votes($id, $now))) {       // and how they ran a city that burned, or struck gold
                $sum[] = hall_case_sql('`r`.`temper`', $ran);
            }
            if (!$p['resident']) {                                       // a player they have had dealings with
                $joins[] = "LEFT JOIN `v4_resident_bonds` AS `b{$i}` ON `b{$i}`.`resident` = `r`.`userid` AND `b{$i}`.`userid` = {$id}";
                $sum[] = "COALESCE(`b{$i}`.`standing`, 0)";
            }
        }
        $mood = crc32("mood/{$week}/{$key}");
        $sums[$p['soul'] !== '' ? -$folk[$p['soul']] : $id] = implode(' + ', $sum) . " + CAST(CRC32(CONCAT(`r`.`userid`, '/{$mood}')) % 9 AS SIGNED) AS `s{$i}`";
        $i++;
    }
    $votes = [];
    if ($sums) {
        $best = 'GREATEST(0, ' . implode(', ', array_map(fn (int $n): string => "`x`.`s{$n}`", range(0, $i - 1))) . ')';
        $pick = '';
        foreach (array_keys($sums) as $n => $candidate) {
            $pick .= " WHEN `x`.`s{$n}` THEN {$candidate}";
        }
        $day = min(6, max(0, (int)hall_gone($city, $now)));
        foreach ($db->all("SELECT `v`, COUNT(*) AS `n` FROM (SELECT CASE {$best}{$pick} ELSE 0 END AS `v` FROM (SELECT " . implode(', ', $sums) . ' FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` LEFT JOIN `v4_firm_staff` AS `j` ON `j`.`userid` = `r`.`userid` ' . implode(' ', $joins)
            . " WHERE `r`.`state` = 1 AND `r`.`home` = ? AND CRC32(CONCAT('polls/{$week}/', `r`.`userid`)) % 100 < ?) AS `x`) AS `y` GROUP BY `v`", [$city, MCC_HALL_R_TURNOUT[0] + MCC_HALL_R_TURNOUT[1] * $day]) as $r) {
            $votes[(int)$r['v']] = (int)$r['n'];
        }
    }
    $db->transaction(function () use ($db, $week, $city, $votes): void {
        $db->exec('DELETE FROM `v4_hall_polls` WHERE `week` = ? AND `city` = ?', [$week, $city]);
        if ($votes) {
            $db->run('INSERT INTO `v4_hall_polls` (`week`, `city`, `candidate`, `votes`) VALUES ' . implode(', ', array_fill(0, count($votes), '(?, ?, ?, ?)')), array_merge(...array_map(fn (int $c, int $n): array => [$week, $city, $c, $n], array_keys($votes), $votes)));
        }
    });
    return $votes;
}

/* ---- in office ---- */

/** The cut they are easy with. */
function resident_cut(int $id, string $party, string $temper): int
{
    return max(0, min(MCC_HALL_TAX_MAX, hall_party($party)['cut'] + (hall_politics()['cut'][$temper] ?? 0) + crc32("cut/{$id}") % 3 - 1));
}

/** Whether they will go back on the poster this week, and on which day of it (2 to 5), or 0. The same whenever it is asked. */
function resident_breaks(int $id, string $temper, string $week): int
{
    return crc32("word/{$week}/{$id}") % 100 < (hall_politics()['breaks'][$temper] ?? 0) ? 2 + crc32("when/{$week}/{$id}") % 4 : 0;
}

/** The policy and the cut that a Don chose for themselves, whatever they have been told to change since: [policy, percent]. $t: their row in v4_hall_terms. */
function hall_own_mind(array $t): array
{
    $c = hall_state()[(int)$t['city']] ?? null;
    return [$c !== null && $c['policy'] !== $c['own_policy'] ? $c['own_policy'] : (string)$t['policy'], $c !== null && $c['own'] < $c['tax'] ? $c['own'] : (int)$t['tax']];
}

/** One resident Don sees to one thing. $t: their row in v4_hall_terms with trade and temper; $u: theirs in users. Returns what: tax, decree, project, bent, build, out, survives or ''. */
function hall_resident_rule(array $t, array $u, ?int $now = null): string
{
    global $db;
    $now ??= time();
    [$id, $city, $party, $temper] = [(int)$t['userid'], (int)$t['city'], (string)$t['party'], (string)$t['temper']];
    $name = (string)$u['username'];
    $broke = $t['policy'] !== $t['promise'];
    // in a thousand days; there are some fifteen of these looks in one. By what they chose themselves: nobody falls sooner for what they were told to do (HarrowOrders.php)
    [$policy, $tax] = hall_own_mind($t);
    $odds = (hall_politics()['scandal'][$temper] ?? 20) + ($policy !== $t['promise'] ? 40 : 0) + ($tax >= 7 ? 25 : 0);
    if (random_int(1, 15000) <= $odds) {
        return hall_scandal($t, $u, $now);
    }
    if ((int)$t['tax_at'] === 0 && ($cut = resident_cut($id, $party, $temper)) !== (int)$t['tax']) {
        return resident_as($u, fn (): ?string => hall_set_tax($id, $city, $cut)) === null ? 'tax' : '';
    }
    $day = 8 - (int)ceil(turf_week_left($now) / 86400);
    $breaks = $broke ? 0 : resident_breaks($id, $temper, (string)$t['week']);
    if ($breaks > 0 && $day >= $breaks) {
        $policy = resident_policy($id, (string)$t['trade'], $temper, '', (string)$t['policy']);
        if (resident_as($u, fn (): ?string => hall_decree($id, $city, $policy)) === null) {
            sway_give($id, -MCC_HALL_SWAY['broke']);
            power_note('hall', 'broke', "{$name} went back on the poster in " . city_name($city) . ': ' . hall_policy((string)$t['promise'])['name'] . ' was promised, and ' . MCC_HALL_POLICIES[$policy]['name'] . ' is what they got.', ['weight' => 2, 'city' => $city, 'who' => $id]);
            return 'decree';
        }
        return '';
    }
    // with millions in the fund, something larger, or a hand in the till (CityProjects.php, CityBent.php)
    $big = city_resident_signs($id, $city, $party, $temper, $u, (int)$db->value('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$city], 0), $now);
    if ($big !== '') {
        return $big === 'bent' ? 'bent' : 'project';
    }
    // a public work, if there is money for it. The careful keep some back; a feast is for a city that a host can feed in one go
    $fund = (int)$db->value('SELECT `balance` FROM `v4_hall_fund` WHERE `city` = ?', [$city], 0) - (in_array($temper, ['cold', 'nervy'], true) ? 40000 : 0);
    if ($fund < min(array_column(MCC_HALL_WORKS, 'cost')) || random_int(1, 3) > 1) {
        return '';
    }
    $running = array_column($db->all('SELECT DISTINCT `work` FROM `v4_hall_works` WHERE `city` = ? AND `until` > ?', [$city, $now]), 'work');
    foreach (count($running) >= MCC_HALL_WORKS_AT_ONCE ? [] : array_diff(hall_party($party)['builds'] ?: array_diff(array_keys(MCC_HALL_WORKS), ['feast']), $running) as $work) {
        if (MCC_HALL_WORKS[$work]['cost'] <= $fund) {
            if (resident_as($u, fn (): ?string => hall_build($id, $city, $work)) !== null) {
                return '';
            }
            sway_give($id, MCC_HALL_SWAY['work']);
            power_note('hall', 'built', "{$name} signed for the " . strtolower(MCC_HALL_WORKS[$work]['name']) . ' in ' . city_name($city) . '.', ['city' => $city, 'who' => $id, 'amount' => MCC_HALL_WORKS[$work]['cost']]);
            return 'build';
        }
    }
    return '';
}

/** Something has come out about a resident who is Don. The patient ride it out more often than not. Whoever cannot stand them does well by it. Returns out or survives. */
function hall_scandal(array $t, array $u, ?int $now = null, ?bool $stays = null): string
{
    global $db;
    $now ??= time();
    [$id, $city, $name] = [(int)$t['userid'], (int)$t['city'], (string)$u['username']];
    [$policy, $tax] = hall_own_mind($t);
    $broke = $policy !== $t['promise'] || $tax >= 7;
    $stays ??= random_int(1, 100) <= (in_array($t['temper'], ['cold', 'kind'], true) ? 60 : 35);
    $w = hall_stump()[$stays ? 'survives' : ($broke && random_int(1, 2) === 1 ? 'petition' : 'out')];
    $line = strtr($w[random_int(0, count($w) - 1)], ['{city}' => city_name($city)]);
    if (!$stays && $db->exec('UPDATE `v4_hall_terms` SET `ousted` = ? WHERE `city` = ? AND `week` = ? AND `userid` = ? AND `ousted` = 0', [$now, $city, $t['week'], $id]) !== 1) {
        return '';
    }
    $rival = (int)$db->value('SELECT `x`.`userid` FROM `v4_residents` AS `r` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `r`.`rival` AND `x`.`state` = 1 WHERE `r`.`userid` = ?', [$id], 0);
    sway_give($id, $stays ? -MCC_HALL_SWAY['broke'] : -MCC_HALL_SWAY['out']);
    $stays || great_deed($id, 'fell');                                   // and the family hears about it
    if (!$stays && $rival > 0) {
        sway_give($rival, MCC_HALL_SWAY['rival']);
        $line .= ' ' . $db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$rival], '') . ' was seen smiling.';
    }
    $text = str_replace('{who}', $name, $line);
    power_note('hall', $stays ? 'survives' : 'scandal', $text, ['weight' => $stays ? 1 : 3, 'city' => $city, 'who' => $id, 'other' => $rival]);
    resident_news('hall', $id, trim(str_replace('{who}', '', $line)), $city, $stays ? 1 : 3, $rival);
    if (!$stays) {
        dons_hold("{$name} is out in " . city_name($city) . '.', $now);
    }
    return $stays ? 'survives' : 'out';
}

/** The next few resident Dons, in the order of their cities, each if they are up and free. Returns [city => what they did]. */
function hall_rule_round(array &$m, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $rows = $db->all('SELECT `t`.*, `r`.`trade`, `r`.`temper`, `r`.`starts` FROM `v4_hall_terms` AS `t` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` WHERE `t`.`week` = ? AND `t`.`ousted` = 0 AND `t`.`closed` = 0 ORDER BY `t`.`city` > ? DESC, `t`.`city` LIMIT ' . MCC_HALL_R_DONS, [turf_week($now), (int)($m['hallrule'] ?? 0)]);
    $out = [];
    foreach ($rows as $t) {
        $m['hallrule'] = (int)$t['city'];
        $u = resident_awake((int)$t['starts'], $now) ? $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `hospital` = 0 AND `jail` = 0', [(int)$t['userid']]) : null;
        if ($u !== null) {
            $out[(int)$t['city']] = $db->transaction(fn (): string => hall_resident_rule($t, $u, $now));
        }
    }
    return $out;
}

resident_house_step('hallstand', 900, function (array &$m): void {
    if (hall_posters_open() && hall_has_residents(hall_next_week())) {
        hall_nominate(hall_next_city($m, 'hallstand'));
    }
});
resident_house_step('hallround', 10800, function (array &$m): void {
    hall_canvass();
});
resident_house_step('hallpoll', 900, function (array &$m): void {
    if (hall_has_residents(hall_next_week())) {
        hall_poll_city(hall_next_city($m, 'hallpoll'));
    }
});
resident_house_step('hallrule', 900, function (array &$m): void {
    hall_rule_round($m);
});

/** Somebody who leaves takes their poster down, and leaves the office. Only when they are sent: whoever is on a ballot or in office is not chosen to go (MCC_RESIDENT_FREE_SQL). */
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_hall_candidates` WHERE `userid` = ? AND `settled` = 0', [$id]);
    $city = $db->value('SELECT `city` FROM `v4_hall_terms` WHERE `userid` = ? AND `closed` = 0 AND `ousted` = 0', [$id]);
    if ($city !== null) {
        $db->exec('UPDATE `v4_hall_terms` SET `ousted` = ? WHERE `userid` = ? AND `closed` = 0 AND `ousted` = 0', [time(), $id]);
        dons_hold('The Don of ' . city_name((int)$city) . ' has left town.');
    }
});
