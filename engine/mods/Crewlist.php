<?php
declare(strict_types=1);

/**
 * LMCodes: how a player without a gang and a gang with a chair to fill find each other. Three ways in, and no others:
 *
 *   ask    an application, kept in `applications` and answered with gang_answer_application() as it always was
 *   walk   a gang whose door is open takes anybody who is what its card asks for, at once
 *   bid    a gang asks somebody who put their own name on the list of people looking; they say yes or no
 *
 * v4_gang_letters keeps one line for each, so that the player can see what became of it and so that there are limits.
 * Joining always goes through crew_seat(), with the player's row locked first and the gang's second, as in gang_act().
 * The page is gangcentral.php, drawn by CrewlistView.php. The words on a gang's door are written in gang_set_card().
 */
const MCC_CREW_ASKS_OPEN = 5;             // applications one player can have waiting at once
const MCC_CREW_ASKS_DAY = 8;              // and send in a day, those they took back included
const MCC_CREW_AGAIN = ['no' => 3, 'back' => 1];      // days before the same gang can be asked again: turned down (for want of a chair, no wait at all), taken back
const MCC_CREW_WALKS_DAY = 1;             // open doors one player can walk through in a day
const MCC_CREW_LEFT_DAYS = 7;             // somebody who left or was thrown out has to ask this long, however open the door is
const MCC_CREW_BIDS_OPEN = 8;             // invitations a gang can have out at once
const MCC_CREW_BIDS_DAY = 12;
const MCC_CREW_BID_DAYS = 3;              // how long one is good for
const MCC_CREW_BID_AGAIN = 7;             // days before the same gang can ask the same player again, whatever became of it
const MCC_CREW_LOOK_DAYS = 7;             // how long a name stays on the list
const MCC_CREW_KEEP_DAYS = 60;            // how long the letters are kept
const MCC_CREW_ASK_MAX = 500;             // characters in an application
const MCC_CREW_PAGE = 12;                 // doors on a page

const MCC_CREW_DOORS = ['open' => 2, 'ask' => 1, 'shut' => -1];      // as kept in v4_gang.open; 0 is a gang that never said
const MCC_CREW_HOURS = ['morn' => ['Mornings', '6 to 12'], 'day' => ['Afternoons', '12 to 18'], 'eve' => ['Evenings', '18 to 24'], 'night' => ['Small hours', '0 to 6']];      // by the city's clock
const MCC_CREW_LANGS = ['en' => 'English', 'ar' => 'Arabic', 'zh' => 'Chinese', 'da' => 'Danish', 'nl' => 'Dutch', 'fi' => 'Finnish', 'fr' => 'French', 'de' => 'German', 'el' => 'Greek', 'hi' => 'Hindi', 'id' => 'Indonesian', 'it' => 'Italian', 'ja' => 'Japanese',
    'no' => 'Norwegian', 'pl' => 'Polish', 'pt' => 'Portuguese', 'ro' => 'Romanian', 'ru' => 'Russian', 'es' => 'Spanish', 'sv' => 'Swedish', 'tl' => 'Tagalog', 'tr' => 'Turkish', 'uk' => 'Ukrainian'];
/** What somebody looking is after, picked from here so that nothing on the list is typed. */
const MCC_CREW_AFTER = ['any' => 'Anything going', 'war' => 'Wars', 'jobs' => 'Big jobs', 'turf' => 'Blocks and turf', 'money' => 'Steady money', 'learn' => 'Somebody to learn from'];
/** What a gang can say with a no. */
const MCC_CREW_NO = ['' => 'No reason given', 'full' => 'No room at present', 'level' => 'Come back a few levels up', 'hours' => 'You keep different hours', 'turn' => 'Do one of us a good turn first', 'shut' => 'Not taking anybody now'];
const MCC_CREW_SORTS = ['near' => 'Your level', 'respect' => 'Most respected', 'lively' => 'Liveliest', 'wars' => 'Most wars won', 'room' => 'Most room', 'new' => 'Newest'];
const MCC_CREW_SIZES = ['small' => ['Up to 5', 0, 5], 'mid' => ['6 to 15', 6, 15], 'big' => ['16 and over', 16, 1000000]];

/* ---- the card on a gang's door ---- */

/** SQL: a player has been in this gang (`g`) in the last week. */
const MCC_CREW_ABOUT = 'EXISTS (SELECT 1 FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID` AND `u`.`user_level` <> 0 AND `u`.`laston` > UNIX_TIMESTAMP() - 604800)';

/** Write the card: whether the door is open, what they want, and one line of their own (stored plain: print it with text_show()). */
function gang_set_card(int $gang, int $by, string $door, int $level, string $hours, string $lang, string $pitch): array
{
    global $db;
    return gang_act($gang, $by, 'invite', function (array $g, array $people) use ($db, $gang, $by, $door, $level, $hours, $lang, $pitch) {
        $pitch = text_clean($pitch);
        if (!isset(MCC_CREW_DOORS[$door]) || ($hours !== '' && !isset(MCC_CREW_HOURS[$hours])) || ($lang !== '' && !isset(MCC_CREW_LANGS[$lang]))) {
            gang_refuse('Pick from what is there.');
        }
        if ($door !== 'shut' && $pitch === '') {
            gang_refuse('Give them one line on why they should come.');
        }
        if (text_length($pitch) > MCC_GANG_PITCH || strlen($pitch) > 255) {
            gang_refuse('Keep it to one line, ' . MCC_GANG_PITCH . ' characters at most.');
        }
        if ($level < 0 || $level > 500) {
            gang_refuse('That is not a level.');
        }
        $was = $db->row('SELECT `open`, `pitch`, `card_by` FROM `v4_gang` WHERE `gang` = ?', [$gang]);
        $who = $was !== null && $was['pitch'] === $pitch && (int)$was['card_by'] > 0 ? (int)$was['card_by'] : $by;        // whoever wrote the words answers for them
        $db->run('INSERT INTO `v4_gang` (`gang`, `open`, `pitch`, `want_level`, `want_hours`, `want_lang`, `card_by`, `card_at`) VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                  ON DUPLICATE KEY UPDATE `open` = VALUES(`open`), `pitch` = VALUES(`pitch`), `want_level` = VALUES(`want_level`), `want_hours` = VALUES(`want_hours`), `want_lang` = VALUES(`want_lang`), `card_by` = VALUES(`card_by`), `card_at` = VALUES(`card_at`)',
            [$gang, MCC_CREW_DOORS[$door], $pitch, $level <= 1 ? 0 : $level, $hours, $lang, $who, time()]);
        if ((int)($was['open'] ?? 0) !== MCC_CREW_DOORS[$door]) {
            gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' ' . ['open' => 'left the door open to newcomers.', 'ask' => 'said newcomers can ask to join.', 'shut' => 'shut the door to newcomers.'][$door]);
        }
        return ['door' => $door];
    });
}

/** Staff take a card down. The gang is told; what it said is in the staff log. */
function crew_strike(int $gang): bool
{
    global $db;
    $card = $db->row('SELECT `h`.`pitch`, `h`.`card_by`, `g`.`gangNAME` FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` WHERE `h`.`gang` = ?', [$gang]);
    if ($card === null || $db->exec("UPDATE `v4_gang` SET `open` = 0, `pitch` = '' WHERE `gang` = ? AND `pitch` = ? AND `pitch` <> ''", [$gang, $card['pitch']]) !== 1) {
        return false;
    }
    gang_log($gang, 'Staff took the card off the door.');
    staff_log('Took down the recruiting card of ' . gang_plain($card['gangNAME']) . " [{$gang}], by [{$card['card_by']}]: " . text_from_html($card['pitch']));
    if ((int)$card['card_by'] > 0) {
        event_add((int)$card['card_by'], 'Staff took down what you wrote on your gang\'s card. Keep it clean and write another.');
    }
    return true;
}

/** Pass a card to the staff, with its words. One player reports the same words once. */
function crew_report(int $gang, int $by): ?string
{
    global $db;
    $card = $db->row('SELECT `h`.`pitch`, IF(`h`.`card_by` > 0, `h`.`card_by`, `g`.`gangPRESIDENT`) AS `who`, `g`.`gangNAME` FROM `v4_gang` AS `h` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `h`.`gang` WHERE `h`.`gang` = ?', [$gang]);
    if ($card === null || $card['pitch'] === '' || (int)$card['who'] === $by) {
        return 'There is nothing there to report.';
    }
    return talk_report('gangcard', crc32("{$gang}:{$card['pitch']}"), $by, (int)$card['who'], 'Recruiting card of ' . gang_plain($card['gangNAME']) . " (gangs.php?action=view&ID={$gang}): \"{$card['pitch']}\"") ? null : 'You have reported that already. Staff have it.';
}

/* ---- the doors ---- */

/** SQL for the least level a gang takes: what its card says, or for the residents' gangs what their charter does. [sql, params] */
function crew_level_sql(): array
{
    [$sql, $params] = ['CASE `x`.`charter`', []];
    foreach (resident_words()['gangs'] as $key => $c) {
        $sql .= ' WHEN ? THEN ?';
        array_push($params, $key, $c[4]);
    }
    // one they founded themselves says it in the charter: resident_charter_make()
    return [$sql . " ELSE IF(LEFT(`x`.`charter`, 1) = '+', CAST(CONV(SUBSTRING(`x`.`charter`, 3, 2), 36, 10) AS UNSIGNED), COALESCE(`h`.`want_level`, 0)) END", $params];
}

/** How a gang takes people: 'open', 'ask', 'shut' or '' (never said). The residents always read what they are sent. */
function crew_door(array $g): string
{
    return ($g['charter'] ?? null) !== null ? 'ask' : (string)(array_search((int)($g['open'] ?? 0), MCC_CREW_DOORS, true) ?: '');
}

/** Whether a gang is out of chairs. In a residents' one somebody gets up for a player, or one is brought in: resident_gang_spare_sql(). */
function crew_full(array $g): bool
{
    return (int)$g['members'] >= (int)$g['gangCAPACITY'] && (($g['charter'] ?? null) === null || (int)$g['spare'] === 0);
}

/** The least level that is any use at this door. A residents' gang meets in its own city, so that has to let them in too. */
function crew_least(array $g): int
{
    return max((int)$g['level'], (int)$g['gate']);
}

/** Why somebody of this level would knock for nothing, in a few plain words, or ''. */
function crew_closed(array $g, int $level): string
{
    return match (true) {
        crew_door($g) === 'shut' => 'Shut',
        crew_least($g) > $level => 'From level ' . crew_least($g),
        crew_full($g) => 'Full',
        default => '',
    };
}

/**
 * Gangs, as the page shows them: the players' first, whatever the order, and the residents' after them. $f: 'taking', 'fit', 'size', 'sort', 'id' (just that one); $level is the reader's.
 * With 'npc', the residents' gangs only, and with 'real' the players'. With 'me' (a player), when they last left each is 'left_at'. Returns [rows, how many there are in all, the page, ['players' => n, 'residents' => n]].
 * Each row has the gang, its card, its 'level' (the least it takes), 'members', how many of them are 'players', 'active', 'won' and 'lost'; a residents' gang also its 'home', the 'gate' (the level that city asks for),
 * 'low' and 'high' (their levels) and 'spare' (whether they would find a player a chair in a full one).
 */
function crew_gangs(array $f, int $level, int $page = 1): array
{
    global $db;
    [$least, $lp] = crew_level_sql();
    $n = '(SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`)';
    $won = "(SELECT COUNT(*) FROM `v4_wars` AS `w` WHERE `w`.`a` = `g`.`gangID` AND `w`.`state` = 'a') + (SELECT COUNT(*) FROM `v4_wars` AS `w` WHERE `w`.`b` = `g`.`gangID` AND `w`.`state` = 'b')";
    $lost = "(SELECT COUNT(*) FROM `v4_wars` AS `w` WHERE `w`.`a` = `g`.`gangID` AND `w`.`state` = 'b') + (SELECT COUNT(*) FROM `v4_wars` AS `w` WHERE `w`.`b` = `g`.`gangID` AND `w`.`state` = 'a')";
    $from = 'FROM `gangs` AS `g` LEFT JOIN `v4_gang` AS `h` ON `h`.`gang` = `g`.`gangID` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city`';
    $spare = resident_gang_spare_sql();
    // a gang that never said counts as taking people, if somebody has been in this week to read a letter
    $takes = '(`x`.`gang` IS NOT NULL OR `h`.`open` > 0 OR COALESCE(`h`.`open`, 0) = 0 AND ' . MCC_CREW_ABOUT . ')';
    [$where, $wp] = [['1 = 1'], []];
    if ((int)($f['id'] ?? 0) > 0) {
        $where[] = '`g`.`gangID` = ?';
        $wp[] = (int)$f['id'];
    }
    if (($f['taking'] ?? false) || ($f['fit'] ?? false)) {
        $where[] = "{$takes} AND ({$n} < `g`.`gangCAPACITY` OR `x`.`gang` IS NOT NULL AND {$spare} > 0)";
    }
    if ($f['fit'] ?? false) {
        $where[] = "{$least} <= ? AND COALESCE(`c`.`cityminlevel`, 0) <= ?";
        array_push($wp, ...[...$lp, $level, $level]);
    }
    if (isset(MCC_CREW_SIZES[$f['size'] ?? ''])) {
        $where[] = "{$n} BETWEEN ? AND ?";
        array_push($wp, MCC_CREW_SIZES[$f['size']][1], MCC_CREW_SIZES[$f['size']][2]);
    }
    $where = implode(' AND ', $where);
    $many = (int)($f['id'] ?? 0) > 0 ? ['players' => 1, 'residents' => 0] : array_map('intval', $db->row("SELECT COUNT(*) - COUNT(`x`.`gang`) AS `players`, COUNT(`x`.`gang`) AS `residents` {$from} WHERE {$where}", $wp) ?? []);
    [$npc, $real] = [(bool)($f['npc'] ?? false), (bool)($f['real'] ?? false)];
    $all = ($npc ? 0 : $many['players']) + ($real ? 0 : $many['residents']);
    $where .= $npc ? ' AND `x`.`gang` IS NOT NULL' : ($real ? ' AND `x`.`gang` IS NULL' : '');
    $sort = ['lively' => '`active` DESC, ', 'wars' => '`won` DESC, ', 'room' => 'CAST(`g`.`gangCAPACITY` AS SIGNED) - `members` DESC, ', 'new' => '`g`.`gangID` DESC, ',
        // those whose door would open come first, and of those the ones whose people are nearest the reader's level
        'near' => "({$least} <= ? AND COALESCE(`c`.`cityminlevel`, 0) <= ? AND {$takes}) DESC, ABS(COALESCE((SELECT AVG(`u`.`level`) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`), 0) - ?), "][$f['sort'] ?? ''] ?? '';
    $sp = ($f['sort'] ?? '') === 'near' ? [...$lp, $level, $level, $level] : [];
    $page = max(1, min($page, max(1, (int)ceil($all / MCC_CREW_PAGE))));
    $rows = $all === 0 ? [] : $db->all("SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPREF`, `g`.`gangDESC`, `g`.`gangRESPECT`, `g`.`gangCAPACITY`, `g`.`gangPRESIDENT`, `g`.`gangVICEPRES`, `p`.`username` AS `boss`, `h`.`xp`, `h`.`rung`, `h`.`open`, `h`.`pitch`, `h`.`want_hours`, `h`.`want_lang`, `h`.`card_by`, COALESCE(`h`.`grade`, 0) AS `grade`, COALESCE(`h`.`grade_best`, 0) AS `grade_best`, `h`.`banner`, `h`.`motto`, `h`.`motto_by`,
        `x`.`charter`, `c`.`cityname` AS `home`, COALESCE(`c`.`cityminlevel`, 0) AS `gate`, (SELECT `l`.`at` FROM `v4_gang_left` AS `l` WHERE `l`.`userid` = ? AND `l`.`gang` = `g`.`gangID`) AS `left_at`, IF(`x`.`gang` IS NULL, '', (SELECT CONCAT(SUM(`u`.`user_level` <> 0), ':', MIN(IF(`u`.`user_level` = 0, `u`.`level`, 9999)), ':', MAX(IF(`u`.`user_level` = 0, `u`.`level`, 0))) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID`)) AS `folk`, IF(`x`.`gang` IS NULL, 0, {$spare}) AS `spare`, {$least} AS `level`, {$n} AS `members`, (SELECT COUNT(*) FROM `users` AS `u` WHERE `u`.`gang` = `g`.`gangID` AND `u`.`laston` > ?) AS `active`, {$won} AS `won`, {$lost} AS `lost`
        {$from} LEFT JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT` WHERE {$where} ORDER BY `x`.`gang` IS NOT NULL, {$sort}`g`.`gangRESPECT` DESC, `g`.`gangID` LIMIT " . MCC_CREW_PAGE . ' OFFSET ' . ($page - 1) * MCC_CREW_PAGE,
        [(int)($f['me'] ?? 0), ...$lp, time() - 7 * 86400, ...$wp, ...$sp]);
    foreach ($rows as &$r) {
        [$r['players'], $r['low'], $r['high']] = array_map('intval', explode(':', (string)$r['folk'] !== '' ? (string)$r['folk'] : "{$r['members']}:0:0"));
    }
    unset($r);
    return [$rows, $all, $page, $many];
}

/**
 * What these gangs are known for, worked out from what they have done and nothing they have said:
 * [gang => ['blocks' => n, 'cities' => [names held this week], 'known' => [up to two sentences, plain text]]].
 */
function crew_known(array $gangs): array
{
    global $db;
    $ids = array_map('intval', array_column($gangs, 'gangID'));
    if (!$ids) {
        return [];
    }
    $in = implode(', ', $ids);
    $out = array_fill_keys($ids, ['blocks' => 0, 'cities' => [], 'say' => []]);
    foreach (turf_standings(null, 1) as $c) {
        $by = (int)($c['holder']['gang'] ?? 0);
        if (isset($out[$by])) {
            $out[$by]['cities'][] = $c['name'];
        }
    }
    $where = $kinds = [];
    foreach ($db->all("SELECT `u`.`gang`, `c`.`cityname`, `b`.`racket`, COUNT(*) AS `n` FROM `v4_blocks` AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `b`.`city` WHERE `u`.`gang` IN ({$in}) GROUP BY `u`.`gang`, `c`.`cityname`, `b`.`racket`") as $b) {
        $g = (int)$b['gang'];
        $out[$g]['blocks'] += (int)$b['n'];
        $where[$g][$b['cityname']] = ($where[$g][$b['cityname']] ?? 0) + (int)$b['n'];
        $kinds[$g][$b['racket']] = ($kinds[$g][$b['racket']] ?? 0) + (int)$b['n'];
    }
    $facts = $db->all("SELECT 'op' AS `k`, `gang`, '' AS `what`, COUNT(*) AS `n` FROM `v4_gang_ops` WHERE `gang` IN ({$in}) AND `state` IN ('clean', 'rough', 'thin') GROUP BY `gang`
        UNION ALL SELECT 'room', `gang`, `room`, `level` FROM `v4_gang_rooms` WHERE `gang` IN ({$in}) AND `level` >= 2
        UNION ALL SELECT 'did', `gang`, `stat`, SUM(`amount`) FROM `v4_gang_deeds` WHERE `gang` IN ({$in}) AND `week` = ? GROUP BY `gang`, `stat`", [turf_week()]);
    $did = $room = [];
    foreach ($facts as $r) {
        $g = (int)$r['gang'];
        $n = (int)$r['n'];
        if ($r['k'] === 'op') {
            $out[$g]['say'][] = [44 + min(30, 2 * $n), $n === 1 ? 'Pulled off a big job together.' : "Pulled off {$n} big jobs together."];
        } elseif ($r['k'] === 'room' && isset(MCC_HQ_ROOMS[$r['what']]) && $n > ($room[$g][0] ?? 0)) {
            $room[$g] = [$n, strtolower(MCC_HQ_ROOMS[$r['what']][0])];
        } elseif ($r['k'] === 'did' && isset(MCC_GANG_DEEDS[$r['what']]) && !in_array($r['what'], ['vault', 'goods', 'armoury', 'daily'], true)) {          // what is in the vault is their own business
            $points = $n / MCC_GANG_DEEDS[$r['what']][0];
            if ($points > ($did[$g][0] ?? 9)) {
                $did[$g] = [$points, number_format($n) . ' ' . MCC_GANG_DEEDS[$r['what']][$n === 1 ? 2 : 3]];
            }
        }
    }
    foreach ($gangs as $g) {
        $id = (int)$g['gangID'];
        $say = $out[$id]['say'];
        if ($out[$id]['cities']) {
            $say[] = [100, 'Holding ' . crew_and($out[$id]['cities']) . ' this week.'];
        }
        if ($out[$id]['blocks'] > 0) {
            arsort($where[$id]);
            arsort($kinds[$id]);
            $n = $out[$id]['blocks'];
            $kind = MCC_RACKETS[array_key_first($kinds[$id])]['name'] ?? '';
            $say[] = [58 + min(30, 3 * $n), ($n === 1 ? 'A block' : "{$n} blocks") . ' in ' . crew_and(array_slice(array_keys($where[$id]), 0, 2)) . ($kind !== '' ? ', mostly ' . lcfirst($kind) : '') . '.'];
        }
        [$won, $lost] = [(int)$g['won'], (int)$g['lost']];
        if ($won + $lost > 0) {
            $say[] = [$won > 0 ? 54 + min(40, 6 * $won) : 20, $won === 0 ? ($lost === 1 ? 'Lost the only war they fought.' : "Fought {$lost} wars and won none.") : ($lost === 0 ? ($won === 1 ? 'Fought one war and won it.' : "Won all {$won} of their wars.") : "Won {$won} of " . ($won + $lost) . ' wars.')];
        }
        if ((int)$g['rung'] >= MCC_LADDER_RUNGS) {
            $say[] = [36 + 3 * (int)$g['rung'], 'Up to ' . ladder_name((int)$g['rung'])[0] . ' on the ladder.'];
        }
        if (isset($room[$id])) {
            $say[] = [30 + 5 * $room[$id][0], 'Runs a ' . $room[$id][1] . ' of level ' . $room[$id][0] . '.'];
        }
        if (isset($did[$id])) {
            $say[] = [34 + min(20, $did[$id][0] / 20), ucfirst($did[$id][1]) . ' this week.'];
        }
        usort($say, fn (array $a, array $b): int => $b[0] <=> $a[0] ?: strcmp($a[1], $b[1]));
        $out[$id]['known'] = array_column(array_slice($say, 0, 2), 1);
        unset($out[$id]['say']);
    }
    return $out;
}

function crew_and(array $names): string
{
    $last = array_pop($names);
    return $names ? implode(', ', $names) . ' and ' . $last : (string)$last;
}

/* ---- in through the door ---- */

/** Do it, or say why not: the letters' version of gang_act(), for somebody who is not in the gang yet. The player's row is locked first, then the gang's. */
function crew_act(int $userid, int $gang, callable $do): array
{
    global $db;
    try {
        return $db->transaction(function () use ($db, $userid, $gang, $do): array {
            $me = $db->row('SELECT `userid`, `username`, `level`, `gang` FROM `users` WHERE `userid` = ? FOR UPDATE', [$userid]) ?? gang_refuse('Nobody by that number.');
            $g = $gang > 0 ? $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$gang]) : null;
            return ['ok' => true, 'name' => $g === null ? '' : gang_plain($g['gangNAME'])] + (array)$do($me, $g);
        });
    } catch (DomainException $no) {
        return ['ok' => false, 'why' => $no->getMessage()];
    }
}

/** Put somebody in a chair. Both rows are locked, and the caller has read them since. Everything else they were waiting for falls away. */
function crew_seat(array $g, int $who): void
{
    global $db;
    if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [(int)$g['gangID']]) >= (int)$g['gangCAPACITY']) {
        gang_refuse('The gang is full.');
    }
    if ($db->exec('UPDATE `users` SET `gang` = ?, `daysingang` = 0 WHERE `userid` = ? AND `gang` = 0', [(int)$g['gangID'], $who]) !== 1) {
        gang_refuse('They are in a gang already.');
    }
    crew_settled($who);
    house_joined((int)$g['gangID'], $who);
}

/** Somebody has a gang now: their applications, invitations and their name on the list go. */
function crew_settled(int $who): void
{
    global $db;
    $db->exec('DELETE FROM `applications` WHERE `appUSER` = ?', [$who]);
    $db->exec("UPDATE `v4_gang_letters` SET `state` = 'gone', `ended` = ? WHERE `userid` = ? AND `state` = 'open'", [time(), $who]);
    $db->exec('DELETE FROM `v4_seekers` WHERE `userid` = ?', [$who]);
}

/** What a gang's card asks for, read under its lock: ['door', 'level' (as crew_least()), 'residents']. */
function crew_card(int $gang): array
{
    global $db;
    $c = $db->row('SELECT `g`.`gangID`, `h`.`open`, `h`.`want_level`, `x`.`charter`, COALESCE(`c`.`cityminlevel`, 0) AS `gate` FROM `gangs` AS `g` LEFT JOIN `v4_gang` AS `h` ON `h`.`gang` = `g`.`gangID` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` WHERE `g`.`gangID` = ?', [$gang]) ?? ['open' => -1, 'charter' => null];
    return ['door' => crew_door($c), 'level' => $c['charter'] !== null ? max((int)$c['gate'], (int)(resident_charter($c['charter'])[4] ?? 0)) : (int)($c['want_level'] ?? 0), 'residents' => $c['charter'] !== null];
}

/** SQL: the player has no letter with this gang that it has yet to answer, and it has not turned them down, or had its letter taken back, so lately that they would have to wait to ask again. The rule is crew_ask()'s. [sql, params]; $gang: a column. */
function crew_may_ask_sql(string $gang, int $userid): array
{
    return ["NOT EXISTS (SELECT 1 FROM `v4_gang_letters` AS `l` WHERE `l`.`userid` = ? AND `l`.`gang` = {$gang} AND `l`.`kind` = 'ask' AND `l`.`why` <> 'full' AND (`l`.`state` = 'open' OR `l`.`state` = 'no' AND `l`.`ended` > ? OR `l`.`state` = 'back' AND `l`.`ended` > ?)
        AND NOT EXISTS (SELECT 1 FROM `v4_gang_letters` AS `m` WHERE `m`.`userid` = `l`.`userid` AND `m`.`gang` = `l`.`gang` AND `m`.`kind` = 'ask' AND `m`.`id` > `l`.`id`))", [$userid, time() - 86400 * MCC_CREW_AGAIN['no'], time() - 86400 * MCC_CREW_AGAIN['back']]];
}

/** Send an application. ['ok', 'name'] or why not. */
function crew_ask(int $userid, int $gang, string $text): array
{
    global $db;
    $text = text_clean($text, true);
    $out = crew_act($userid, $gang, function (array $me, ?array $g) use ($db, $userid, $gang, $text): array {
        if ($g === null) {
            gang_refuse('There is no such gang any more.');
        }
        if ((int)$me['gang'] > 0) {
            gang_refuse('You are in a gang already. Leave it first.');
        }
        if ($text === '' || text_length($text) > MCC_CREW_ASK_MAX) {
            gang_refuse($text === '' ? 'Give them a reason.' : 'Keep it under ' . MCC_CREW_ASK_MAX . ' characters.');
        }
        if ($db->value('SELECT 1 FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ? LIMIT 1', [$userid, $gang]) !== null) {
            gang_refuse('They have your application. Wait for an answer.');
        }
        $card = crew_card($gang);
        if ($card['door'] === 'shut') {
            gang_refuse('Their door is shut. They are not reading applications.');
        }
        if ((int)$me['level'] < $card['level']) {
            gang_refuse("They want level {$card['level']}. You are level {$me['level']}.");
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `applications` WHERE `appUSER` = ?', [$userid]) >= MCC_CREW_ASKS_OPEN) {
            gang_refuse('You have ' . MCC_CREW_ASKS_OPEN . ' applications waiting. Take one back, or wait for an answer.');
        }
        $now = time();
        if ((int)$db->value("SELECT COUNT(*) FROM `v4_gang_letters` WHERE `userid` = ? AND `at` > ? AND `kind` = 'ask'", [$userid, $now - 86400]) >= MCC_CREW_ASKS_DAY) {
            gang_refuse('You have asked ' . MCC_CREW_ASKS_DAY . ' times in a day. Word gets round. Try tomorrow.');
        }
        $last = $db->row("SELECT `state`, `ended`, `why` FROM `v4_gang_letters` WHERE `userid` = ? AND `gang` = ? AND `kind` = 'ask' ORDER BY `id` DESC LIMIT 1", [$userid, $gang]);
        $wait = $last === null || $last['why'] === 'full' ? 0 : (int)$last['ended'] + 86400 * (MCC_CREW_AGAIN[$last['state']] ?? 0) - $now;
        if ($last !== null && $last['state'] !== 'open' && $wait > 0) {
            gang_refuse(($last['state'] === 'no' ? 'They said no. ' : 'You took your last one back. ') . 'You can ask them again in ' . crew_wait($wait) . '.');
        }
        $app = $db->insert('applications', ['appUSER' => $userid, 'appGANG' => $gang, 'appTEXT' => $text, 'appTIME' => $now]);
        $db->exec('DELETE FROM `v4_gang_letters` WHERE `userid` = ? AND `at` < ?', [$userid, $now - MCC_CREW_KEEP_DAYS * 86400]);
        $db->insert('v4_gang_letters', ['userid' => $userid, 'gang' => $gang, 'gang_name' => $g['gangNAME'], 'kind' => 'ask', 'app' => $app, 'at' => $now]);
        gang_log($gang, gang_player_link($userid, (string)$me['username']) . ' sent an application to join this gang.');
        if ($card['residents']) {
            resident_gang_asked($gang);
        }
        return ['residents' => $card['residents'], 'boss' => $card['residents'] ? 0 : (int)$g['gangPRESIDENT'], 'who' => gang_player_link($userid, (string)$me['username'])];
    });
    if (($out['boss'] ?? 0) > 0) {                       // after the locks are gone: the president's row is not one of them
        event_add($out['boss'], "{$out['who']} has asked to join your gang. <a href='yourgang.php?action=staff&amp;act2=apps'>Read the application</a>");
    }
    return $out;
}

function crew_wait(int $seconds): string
{
    $n = $seconds >= 2 * 86400 ? (int)ceil($seconds / 86400) : max(1, (int)ceil($seconds / 3600));
    return $n . ($seconds >= 2 * 86400 ? ' days' : ($n === 1 ? ' hour' : ' hours'));
}

/** Take an application back. */
function crew_unask(int $userid, int $app): array
{
    global $db;
    $gang = (int)$db->value('SELECT `appGANG` FROM `applications` WHERE `appID` = ? AND `appUSER` = ?', [$app, $userid], 0);
    return crew_act($userid, $gang, function (array $me, ?array $g) use ($db, $userid, $app, $gang): array {
        if ($gang === 0 || $db->exec('DELETE FROM `applications` WHERE `appID` = ? AND `appUSER` = ?', [$app, $userid]) !== 1) {
            gang_refuse('That application is not there any more. They may have answered it.');
        }
        crew_answered($app, 'back');
        if ($g !== null) {
            gang_log($gang, gang_player_link($userid, (string)$me['username']) . ' took back their application.');
        }
        return [];
    });
}

/** An application has been answered: note it on the player's letters. */
function crew_answered(int $app, string $state, string $why = ''): void
{
    global $db;
    $db->exec("UPDATE `v4_gang_letters` SET `state` = ?, `why` = ?, `ended` = ? WHERE `app` = ? AND `kind` = 'ask' AND `state` = 'open'", [$state, $why, time(), $app]);
}

/** Why somebody cannot walk in, or null. For the page, and again under the locks. $left is when they left this gang, 0 for never. */
function crew_bar(array $me, string $door, int $level, int $left, int $walked): ?string
{
    return match (true) {
        (int)$me['gang'] > 0 => 'You are in a gang already. Leave it first.',
        $door !== 'open' => 'That door is not open. You have to ask.',
        (int)$me['level'] < $level => "They want level {$level}. You are level {$me['level']}.",
        $left > time() - MCC_CREW_LEFT_DAYS * 86400 => 'You were in this gang not long ago. This time you have to ask.',
        $walked >= MCC_CREW_WALKS_DAY => 'You have walked in on one gang already today. Stay a while, or ask.',
        default => null,
    };
}

/** Walk through an open door. */
function crew_walk(int $userid, int $gang): array
{
    global $db;
    $out = crew_act($userid, $gang, function (array $me, ?array $g) use ($db, $userid, $gang): array {
        if ($g === null) {
            gang_refuse('There is no such gang any more.');
        }
        $card = crew_card($gang);
        $no = crew_bar($me, $card['door'], $card['level'], (int)$db->value('SELECT `at` FROM `v4_gang_left` WHERE `userid` = ? AND `gang` = ?', [$userid, $gang], 0),
            (int)$db->value("SELECT COUNT(*) FROM `v4_gang_letters` WHERE `userid` = ? AND `kind` = 'walk' AND `at` > ?", [$userid, time() - 86400]));
        if ($no !== null) {
            gang_refuse($no);
        }
        if (in_array($userid, crew_kept_out($gang), true)) {          // somebody at the desk wants nothing to do with them
            gang_refuse('Not this one. You will have to ask.');
        }
        crew_seat($g, $userid);
        $db->insert('v4_gang_letters', ['userid' => $userid, 'gang' => $gang, 'gang_name' => $g['gangNAME'], 'kind' => 'walk', 'at' => time(), 'state' => 'yes', 'ended' => time()]);
        gang_log($gang, gang_player_link($userid, (string)$me['username']) . ' walked in through the open door.');
        return ['boss' => (int)$g['gangPRESIDENT'], 'who' => gang_player_link($userid, (string)$me['username'])];
    });
    if (($out['boss'] ?? 0) > 0) {
        event_add($out['boss'], "{$out['who']} walked in through your gang's open door. <a href='yourgang.php?action=members'>Say hello</a>");
    }
    return $out;
}

/** Players the president or vice-president has on their black list. */
function crew_kept_out(int $gang): array
{
    global $db;
    return array_map('intval', array_column($db->all('SELECT `b`.`bl_ADDED` FROM `gangs` AS `g` INNER JOIN `blacklist` AS `b` ON `b`.`bl_ADDER` IN (`g`.`gangPRESIDENT`, `g`.`gangVICEPRES`) WHERE `g`.`gangID` = ?', [$gang]), 'bl_ADDED'));
}

/* ---- people looking for a gang ---- */

/** Put a name on the list, or change what it says. It comes off by itself. */
function crew_look(int $userid, string $after, string $hours, string $lang): array
{
    global $db;
    return crew_act($userid, 0, function (array $me) use ($db, $userid, $after, $hours, $lang): array {
        if ((int)$me['gang'] > 0) {
            gang_refuse('You have a gang. The list is for people who do not.');
        }
        if (!isset(MCC_CREW_AFTER[$after]) || ($hours !== '' && !isset(MCC_CREW_HOURS[$hours])) || ($lang !== '' && !isset(MCC_CREW_LANGS[$lang]))) {
            gang_refuse('Pick from what is there.');
        }
        $db->run('INSERT INTO `v4_seekers` (`userid`, `at`, `until`, `after`, `hours`, `lang`) VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `at` = VALUES(`at`), `until` = VALUES(`until`), `after` = VALUES(`after`), `hours` = VALUES(`hours`), `lang` = VALUES(`lang`)',
            [$userid, time(), time() + MCC_CREW_LOOK_DAYS * 86400, $after, $hours, $lang]);
        $db->exec('DELETE FROM `v4_seekers` WHERE `until` < ?', [time() - 86400]);
        return [];
    });
}

function crew_unlook(int $userid): bool
{
    global $db;
    return $db->exec('DELETE FROM `v4_seekers` WHERE `userid` = ?', [$userid]) === 1;
}

/** Who is looking, for somebody who takes people in: not those who want nothing to do with the reader, or the other way about. Those the gang would take come first. */
function crew_lookers(int $reader, int $gang, int $level, int $limit = 40): array
{
    global $db;
    return $db->all("SELECT `s`.*, `u`.`username`, `u`.`level`, `u`.`daysold`, `u`.`laston`, `u`.`hospital`, `u`.`jail`, `c`.`cityname`, (SELECT 1 FROM `applications` AS `a` WHERE `a`.`appUSER` = `s`.`userid` AND `a`.`appGANG` = ? LIMIT 1) AS `asked`,
        (SELECT MAX(`l`.`at`) FROM `v4_gang_letters` AS `l` WHERE `l`.`gang` = ? AND `l`.`kind` = 'bid' AND `l`.`userid` = `s`.`userid`) AS `bid`
        FROM `v4_seekers` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `u`.`location` WHERE `s`.`until` > ? AND `u`.`gang` = 0
        AND NOT EXISTS (SELECT 1 FROM `blacklist` WHERE (`bl_ADDER` = `s`.`userid` AND `bl_ADDED` = ?) OR (`bl_ADDER` = ? AND `bl_ADDED` = `s`.`userid`))
        ORDER BY `u`.`level` >= ? DESC, `s`.`at` DESC, `s`.`userid` LIMIT " . max(1, min(100, $limit)), [$gang, $gang, time(), $reader, $reader, $level]);
}

/** Ask somebody on the list to join. */
function crew_bid(int $gang, int $by, int $who): array
{
    global $db;
    return gang_act($gang, $by, 'invite', function (array $g, array $people) use ($db, $gang, $by, $who): array {
        $now = time();
        if ($who === $by || !isset($people[$who]) || (int)$people[$who]['gang'] !== 0 || $db->value('SELECT 1 FROM `v4_seekers` WHERE `userid` = ? AND `until` > ?', [$who, $now]) === null || talk_ignores($who, $by)) {
            gang_refuse('They are not on the list any more.');
        }
        if ($db->value('SELECT 1 FROM `applications` WHERE `appUSER` = ? AND `appGANG` = ? LIMIT 1', [$who, $gang]) !== null) {
            gang_refuse('They have asked you already. Answer that instead.');
        }
        if ($db->value("SELECT 1 FROM `v4_gang_letters` WHERE `gang` = ? AND `kind` = 'bid' AND `userid` = ? AND `at` > ? LIMIT 1", [$gang, $who, $now - MCC_CREW_BID_AGAIN * 86400]) !== null) {
            gang_refuse('The gang has asked them already this week. Once is an invitation.');
        }
        $out = $db->row("SELECT COALESCE(SUM(`state` = 'open' AND `until` > ?), 0) AS `open`, COALESCE(SUM(`at` > ?), 0) AS `day` FROM `v4_gang_letters` WHERE `gang` = ? AND `kind` = 'bid' AND `at` > ?", [$now, $now - 86400, $gang, $now - 7 * 86400]);
        if ((int)$out['open'] >= MCC_CREW_BIDS_OPEN || (int)$out['day'] >= MCC_CREW_BIDS_DAY) {
            gang_refuse((int)$out['open'] >= MCC_CREW_BIDS_OPEN ? 'You have ' . MCC_CREW_BIDS_OPEN . ' invitations out. Wait for an answer, or take one back.' : 'That is ' . MCC_CREW_BIDS_DAY . ' invitations in a day. Enough for one day.');
        }
        if ((int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$gang]) >= (int)$g['gangCAPACITY']) {
            gang_refuse('The gang is full. Buy more room first.');
        }
        $db->insert('v4_gang_letters', ['userid' => $who, 'gang' => $gang, 'gang_name' => $g['gangNAME'], 'kind' => 'bid', 'by' => $by, 'at' => $now, 'until' => $now + MCC_CREW_BID_DAYS * 86400]);
        event_add($who, gang_player_link($by, $people[$by]['username']) . ' wants you in their gang, ' . gang_link($g) . ". <a href='gangcentral.php?view=letters'>Say yes or no</a>. It is good for " . MCC_CREW_BID_DAYS . ' days.');
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' asked ' . gang_player_link($who, $people[$who]['username']) . ' to join.');
        return ['name' => $people[$who]['username']];
    }, [$who]);
}

/** Take an invitation back before it is answered. */
function crew_unbid(int $gang, int $by, int $id): array
{
    global $db;
    $who = (int)$db->value("SELECT `userid` FROM `v4_gang_letters` WHERE `id` = ? AND `gang` = ? AND `kind` = 'bid'", [$id, $gang], 0);
    return gang_act($gang, $by, 'invite', function (array $g, array $people) use ($db, $gang, $by, $id, $who): array {
        if ($who === 0 || $db->exec("UPDATE `v4_gang_letters` SET `state` = 'back', `ended` = ? WHERE `id` = ? AND `gang` = ? AND `kind` = 'bid' AND `state` = 'open'", [time(), $id, $gang]) !== 1) {
            gang_refuse('That invitation has been answered already.');
        }
        $name = $people[$who]['username'] ?? 'somebody who left';
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' took back the invitation to ' . e($name) . '.');
        return ['name' => $name];
    }, $who > 0 ? [$who] : []);
}

/** Say yes or no to an invitation. */
function crew_reply(int $userid, int $id, bool $yes): array
{
    global $db;
    $bid = $db->row("SELECT `gang`, `by` FROM `v4_gang_letters` WHERE `id` = ? AND `userid` = ? AND `kind` = 'bid'", [$id, $userid]);
    $out = crew_act($userid, (int)($bid['gang'] ?? 0), function (array $me, ?array $g) use ($db, $userid, $id, $yes, $bid): array {
        $live = $bid === null ? null : $db->row("SELECT `state`, `until` FROM `v4_gang_letters` WHERE `id` = ? AND `userid` = ? FOR UPDATE", [$id, $userid]);
        if ($live === null || $g === null || $live['state'] !== 'open' || (int)$live['until'] <= time()) {
            gang_refuse('That invitation is not good any more.');
        }
        if ($yes && (int)$me['gang'] > 0) {
            gang_refuse('You are in a gang already. Leave it first.');
        }
        $db->exec('UPDATE `v4_gang_letters` SET `state` = ?, `ended` = ? WHERE `id` = ?', [$yes ? 'yes' : 'no', time(), $id]);
        $link = gang_player_link($userid, (string)$me['username']);
        if ($yes) {
            crew_seat($g, $userid);
        }
        gang_log((int)$g['gangID'], $yes ? "{$link} took up the invitation and is in." : "{$link} was asked to join, and said no.");
        return ['who' => $link];
    });
    if ($out['ok']) {
        event_add((int)$bid['by'], $yes ? "{$out['who']} said yes and is in your gang." : "{$out['who']} thanked you for the invitation, and said no to the gang.");
    }
    return $out;
}

/* ---- what a player sees of all this ---- */

/** ['asks' => applications waiting, 'bids' => invitations to answer, 'past' => what came of the last ones, 'look' => their own line on the list or null]. */
function crew_letters(int $userid, bool $look = true): array
{
    global $db;
    $now = time();
    $rows = $db->all('SELECT `l`.*, `g`.`gangPREF`, `g`.`gangID`, `u`.`username` AS `by_name` FROM `v4_gang_letters` AS `l` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `l`.`gang` LEFT JOIN `users` AS `u` ON `u`.`userid` = `l`.`by` WHERE `l`.`userid` = ? ORDER BY `l`.`id` DESC LIMIT 60', [$userid]);
    return [
        'asks' => $db->all('SELECT `a`.*, `g`.`gangNAME`, `g`.`gangPREF`, `p`.`laston` FROM `applications` AS `a` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `a`.`appGANG` LEFT JOIN `users` AS `p` ON `p`.`userid` = `g`.`gangPRESIDENT` WHERE `a`.`appUSER` = ? ORDER BY `a`.`appID` DESC LIMIT 50', [$userid]),
        'bids' => array_values(array_filter($rows, fn (array $l): bool => $l['kind'] === 'bid' && $l['state'] === 'open' && (int)$l['until'] > $now && $l['gangID'] !== null)),
        'past' => array_slice(array_values(array_filter($rows, fn (array $l): bool => $l['state'] !== 'open' || ($l['kind'] === 'bid' && (int)$l['until'] <= $now))), 0, 8),
        'walked' => count(array_filter($rows, fn (array $l): bool => $l['kind'] === 'walk' && (int)$l['at'] > $now - 86400)),       // for the page; crew_walk() counts again under the lock
        'look' => !$look ? null : $db->row('SELECT * FROM `v4_seekers` WHERE `userid` = ? AND `until` > ?', [$userid, $now]),
    ];
}

/** Invitations a gang has out. */
function crew_bids(int $gang): array
{
    global $db;
    return $db->all("SELECT `l`.`id`, `l`.`userid`, `l`.`until`, `u`.`username`, `u`.`level` FROM `v4_gang_letters` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`gang` = ? AND `l`.`kind` = 'bid' AND `l`.`state` = 'open' AND `l`.`until` > ? AND `l`.`at` > ? ORDER BY `l`.`id`", [$gang, time(), time() - 8 * 86400]);
}

/** A gang is closing: everybody still waiting to hear from it is told, and their letters lose the way to it. Called by gang_close(), with those people locked. */
function crew_fold(array $g): void
{
    global $db;
    $gang = (int)$g['gangID'];
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (SELECT `appUSER` FROM `applications` WHERE `appGANG` = ?) ORDER BY `userid`', [$gang]) as $u) {
        event_add((int)$u['userid'], 'The ' . gang_show($g['gangNAME'] ?? '') . " gang broke up before it answered your application. <a href='gangcentral.php'>There are others</a>.");
    }
    $db->exec('DELETE FROM `applications` WHERE `appGANG` = ?', [$gang]);
    $db->exec("UPDATE `v4_gang_letters` SET `gang` = 0, `ended` = IF(`state` = 'open', ?, `ended`), `state` = IF(`state` = 'open', 'gone', `state`) WHERE `gang` = ?", [time(), $gang]);
}
