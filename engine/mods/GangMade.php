<?php
declare(strict_types=1);

/**
 * LMCodes: being made. From the day somebody joins there is a way to belong:
 *
 *   ask     they ask a member who is made, or holds office, to stand up for them. Nobody answers in two days, or there is nobody
 *           to ask: whoever is behind the bar does it. A sponsor can also offer, without being asked
 *   path    three things. One the sponsor picks, one the house picks, both counted by the game from that moment (engine/Progress.php);
 *           and a small scene with no right answer, which is brought up again later (engine/gang/oath.php). And three days in the gang
 *   call    everybody is told, and stands in the room for them. As soon as two others are there (or one, in a small gang), or a day
 *           has gone by, they say the oath, in the words the president chose
 *   made    it is on their profile, their word at the table counts double, and they can stand up for others. It is not taken away: somebody
 *           who leaves and comes back is still made
 *
 * It costs nothing and pays nothing. Members from before there was any of this start where everybody does; so does a president.
 */
const MCC_MADE_DAYS = 3;                   // days in the gang before it can be said
const MCC_MADE_WAIT = 2 * 86400;           // for a sponsor's answer
const MCC_MADE_CALL = 86400;               // how long people have to come and stand in the room
const MCC_MADE_STAND = 2;                  // others who have to be there, if there are that many about
/** What can be asked: key => [counter, how many, in the sponsor's words, may the house pick it]. */
const MCC_MADE_ASKS = [
    'fights' => ['fights_won', 4, 'Win four fights, with people who were awake.', false],
    'crimes' => ['crimes', 40, 'Forty crimes. Any size. I want to see that you turn up.', true],
    'capers' => ['capers', 6, 'Six crimes done properly, from the plan to the way out.', false],
    'missions' => ['missions', 5, 'Finish five missions. I like people who finish.', true],
    'heist' => ['heists', 1, 'One heist, with other people. Come back with all of them.', false],
    'gym' => ['gym', 100, 'A hundred sessions at the gym. There are a lot of stairs in this life.', true],
    'streets' => ['encounters', 6, 'Get into six encounters on the streets, and out of them.', true],
    'daily' => ['daily', 3, 'Three daily rewards. All it takes is being here three days running.', true],
    'craft' => ['crafted', 3, 'Make three things with your own hands.', false],
];

/** The four lines of an oath. $oath is "2-0-5-1", or '' for the house's own. */
function made_oath(string $oath, int $gang): array
{
    $parts = house_words('oath')['oath'];
    $p = preg_match('/^\d-\d-\d-\d$/', $oath) ? array_map('intval', explode('-', $oath)) : [];
    $r = art_random($gang * 613 + 11);
    $out = [];
    foreach (array_keys($parts) as $i => $k) {
        $own = $r(0, count($parts[$k][1]) - 1);
        $out[$k] = isset($p[$i], $parts[$k][1][$p[$i]]) ? $p[$i] : $own;
    }
    return $out;
}

function made_set_oath(int $gang, int $by, array $pick): array
{
    global $db;
    return gang_act($gang, $by, 'president', function (array $g, array $people) use ($db, $gang, $by, $pick) {
        $oath = [];
        foreach (house_words('oath')['oath'] as $k => [, $lines]) {
            if (!isset($pick[$k], $lines[$pick[$k]])) {
                gang_refuse('An oath has four parts. Pick one of each.');
            }
            $oath[] = (int)$pick[$k];
        }
        $db->exec('UPDATE `v4_gang_house` SET `oath` = ? WHERE `gang` = ?', [implode('-', $oath), $gang]);
        gang_log($gang, gang_player_link($by, $people[$by]['username']) . ' chose the words that are said when somebody is made.');
        return [];
    });
}

/** Members who can stand up for somebody else: made, or in office. $members is from gang_members(). */
function made_sponsors(array $g, array $members, int $not = 0): array
{
    return array_filter($members, fn (array $m): bool => (int)$m['userid'] !== $not && !resident_named($m['username']) && ($m['made'] !== null || gang_role($g, (int)$m['userid']) !== 'member'));
}

/** Whether whoever is behind the bar may stand in: they hold office, nobody who could sponsor them is about, or somebody was asked and has not answered. */
function made_bar_may(array $g, array $members, int $me, ?array $row): bool
{
    if (gang_role($g, $me) !== 'member' || $row !== null && $row['state'] === 'ask' && (int)$row['asked'] < time() - MCC_MADE_WAIT) {
        return true;
    }
    return !array_filter(made_sponsors($g, $members, $me), fn (array $m): bool => (int)$m['laston'] > time() - MCC_HOUSE_ABOUT * 86400);
}

/** The row of somebody's way in, or null. */
function made_row(int $gang, int $who, bool $lock = false): ?array
{
    global $db;
    return $db->row('SELECT * FROM `v4_gang_made` WHERE `gang` = ? AND `userid` = ?' . ($lock ? ' FOR UPDATE' : ''), [$gang, $who]);
}

/** Start somebody on their three things. $ask is a key of MCC_MADE_ASKS. Both locked. */
function made_begin(int $gang, int $who, int $sponsor, string $ask): void
{
    global $db;
    $house = array_keys(array_filter(MCC_MADE_ASKS, fn (array $a, string $k): bool => $a[3] && $a[0] !== MCC_MADE_ASKS[$ask][0], ARRAY_FILTER_USE_BOTH));
    $second = $house[random_int(0, count($house) - 1)];
    $tests = array_keys(house_words('oath')['tests']);
    $db->run("INSERT INTO `v4_gang_made` (`gang`, `userid`, `state`, `sponsor`, `asked`, `ask1`, `base1`, `ask2`, `base2`, `test`) VALUES (?, ?, 'path', ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE `state` = 'path', `sponsor` = VALUES(`sponsor`), `ask1` = VALUES(`ask1`), `base1` = VALUES(`base1`), `ask2` = VALUES(`ask2`), `base2` = VALUES(`base2`), `test` = VALUES(`test`)",
        [$gang, $who, $sponsor, time(), $ask, progress_get($who, MCC_MADE_ASKS[$ask][0]), $second, progress_get($who, MCC_MADE_ASKS[$second][0]), $tests[random_int(0, count($tests) - 1)]]);
}

/** Ask somebody to stand up for you; 0 is whoever is behind the bar. */
function made_ask(int $gang, int $me, int $sponsor): array
{
    $members = gang_members($gang);
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($gang, $me, $sponsor, $members) {
        global $db;
        $row = made_row($gang, $me, true);
        if ($row !== null && $row['state'] !== 'ask') {
            gang_refuse($row['state'] === 'made' ? 'You are made. It is only done once.' : 'Somebody has stood up for you already.');
        }
        if ($sponsor === 0) {
            if (!made_bar_may($g, $members, $me, $row)) {
                gang_refuse('Ask one of the others first. If they have not answered in two days, the bar will.');
            }
            $asks = array_keys(array_filter(MCC_MADE_ASKS, fn (array $a): bool => $a[3]));
            made_begin($gang, $me, 0, $asks[random_int(0, count($asks) - 1)]);
            return ['name' => '', 'me' => $people[$me]['username'], 'g' => $g['gangNAME']];
        }
        if ((int)($people[$sponsor]['gang'] ?? 0) !== $gang || !isset(array_column(made_sponsors($g, $members, $me), null, 'userid')[$sponsor])) {
            gang_refuse('They cannot stand up for anybody yet.');
        }
        if ($row !== null && (int)$row['sponsor'] === $sponsor) {
            gang_refuse('You have asked them. Give them time.');
        }
        $db->run("INSERT INTO `v4_gang_made` (`gang`, `userid`, `state`, `sponsor`, `asked`) VALUES (?, ?, 'ask', ?, ?) ON DUPLICATE KEY UPDATE `sponsor` = VALUES(`sponsor`)", [$gang, $me, $sponsor, time()]);
        return ['name' => $people[$sponsor]['username'], 'me' => $people[$me]['username']];
    }, $sponsor > 0 ? [$sponsor] : []);
    if ($r['ok'] && $sponsor > 0) {
        event_add($sponsor, gang_player_link($me, $r['me']) . " asks you to stand up for them in the gang. <a href='yourgang.php?action=made'>Answer them</a>.");
    }
    return $r;
}

/** Stand up for somebody, asked or not, and pick the first thing they have to do. */
function made_vouch(int $gang, int $me, int $who, string $ask): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($gang, $me, $who, $ask) {
        if (!isset(MCC_MADE_ASKS[$ask])) {
            gang_refuse('Say what you want to see from them.');
        }
        if ($who === $me || (int)($people[$who]['gang'] ?? 0) !== $gang || resident_named($people[$who]['username'])) {
            gang_refuse('That is not somebody you can stand up for.');
        }
        if (gang_role($g, $me) === 'member' && (made_row($gang, $me)['state'] ?? '') !== 'made') {
            gang_refuse('You have to be made yourself, or hold office.');
        }
        $row = made_row($gang, $who, true);
        if ($row !== null && $row['state'] !== 'ask') {
            gang_refuse('Somebody has stood up for them already.');
        }
        made_begin($gang, $who, $me, $ask);
        gang_log($gang, gang_player_link($me, $people[$me]['username']) . ' stood up for ' . gang_player_link($who, $people[$who]['username']) . '.');
        return ['name' => $people[$who]['username'], 'me' => $people[$me]['username']];
    }, [$who]);
    if ($r['ok']) {
        event_add($who, gang_player_link($me, $r['me']) . " has stood up for you. There are three things. <a href='yourgang.php?action=made'>See what they are</a>.");
    }
    return $r;
}

/** Not this one, not by me. */
function made_no(int $gang, int $me, int $who): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $who) {
        if ($db->exec("DELETE FROM `v4_gang_made` WHERE `gang` = ? AND `userid` = ? AND `sponsor` = ? AND `state` = 'ask'", [$gang, $who, $me]) !== 1) {
            gang_refuse('They are not asking you.');
        }
        return ['name' => $people[$who]['username'] ?? '', 'me' => $people[$me]['username']];
    }, [$who]);
    if ($r['ok']) {
        event_add($who, gang_player_link($me, $r['me']) . " will not stand up for you just yet. <a href='yourgang.php?action=made'>Ask somebody else</a>.");
    }
    return $r;
}

/** What somebody did in the scene they were put in. */
function made_answer(int $gang, int $me, string $way): array
{
    global $db;
    return gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $way) {
        $row = made_row($gang, $me, true);
        $test = house_words('oath')['tests'][$row['test'] ?? ''] ?? null;
        if ($row === null || $row['state'] !== 'path' || $row['answer'] !== '' || $test === null) {
            gang_refuse('That has been and gone.');
        }
        if (!isset($test[2][$way])) {
            gang_refuse('Do one thing or another.');
        }
        $db->exec('UPDATE `v4_gang_made` SET `answer` = ? WHERE `gang` = ? AND `userid` = ?', [$way, $gang, $me]);
        house_note($gang, 'test', $me, $people[$me]['username'], 0, lcfirst($test[0]) . ', and ' . made_did($test[2][$way][0]));
        return ['test' => $row['test'], 'way' => $way];
    });
}

/** "Hand it over the bar, sealed" as part of a sentence about somebody. */
function made_did(string $label): string
{
    return 'chose to ' . lcfirst($label);
}

/** The three things and how far they are: [[words, have, of], ...], and 'ready' when nothing is left. $row is their row, $days their days in the gang. */
function made_path(array $row, int $who, int $days): array
{
    $out = [];
    foreach ([1, 2] as $i) {
        $a = MCC_MADE_ASKS[$row["ask{$i}"]] ?? null;
        if ($a !== null) {
            $out[] = [$a[2], max(0, min($a[1], progress_get($who, $a[0]) - (int)$row["base{$i}"])), $a[1]];
        }
    }
    $ready = $row['answer'] !== '' && $days >= MCC_MADE_DAYS && !array_filter($out, fn (array $a): bool => $a[1] < $a[2]);
    return ['asks' => $out, 'ready' => $ready];
}

/** Call everybody in. The one it is about, or their sponsor. */
function made_call(int $gang, int $me, int $who): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $who) {
        $row = made_row($gang, $who, true);
        if ($row === null || (int)($people[$who]['gang'] ?? 0) !== $gang || $me !== $who && (int)$row['sponsor'] !== $me) {
            gang_refuse('That is for them to call, or whoever stood up for them.');
        }
        if ($row['state'] !== 'path') {
            gang_refuse($row['state'] === 'call' ? 'Everybody has been told.' : 'There is nothing to call.');
        }
        if (!made_path($row, $who, (int)$people[$who]['daysingang'])['ready']) {
            gang_refuse('Not everything is done yet.');
        }
        $db->exec("UPDATE `v4_gang_made` SET `state` = 'call', `until` = ? WHERE `gang` = ? AND `userid` = ?", [time() + MCC_MADE_CALL, $gang, $who]);
        if ($me !== $who) {
            $db->run('INSERT IGNORE INTO `v4_gang_stood` (`gang`, `userid`, `witness`, `at`) VALUES (?, ?, ?, ?)', [$gang, $who, $me, time()]);
        }
        gang_log($gang, 'Everybody is called in: ' . gang_player_link($who, $people[$who]['username']) . ' is to be made.');
        return ['name' => $people[$who]['username']];
    }, [$who]);
    if ($r['ok']) {
        house_tell($gang, gang_player_link($who, $r['name']) . " is to be made. <a href='yourgang.php?action=made'>Come and stand in the room</a>.", $me);
        chat_notice("g{$gang}", text_from_html($r['name']) . ' is to be made. Come and stand in the room.', 'made');
    }
    return $r;
}

/** How many others have to be standing there: two, or as many as there are about if that is fewer. Residents do not come. */
function made_need(int $gang, int $who): int
{
    global $db;
    return min(MCC_MADE_STAND, (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ? AND `userid` <> ? AND `user_level` > 0 AND `laston` > ?', [$gang, $who, time() - MCC_GTABLE_TELL * 86400], 0));
}

/** Come and stand in the room for somebody. */
function made_stand(int $gang, int $me, int $who): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me, $who) {
        if ($who === $me) {
            gang_refuse('You are the one in the middle.');
        }
        if ((made_row($gang, $who, true)['state'] ?? '') !== 'call') {
            gang_refuse('It is over, or it has not been called.');
        }
        if ($db->exec('INSERT IGNORE INTO `v4_gang_stood` (`gang`, `userid`, `witness`, `at`) VALUES (?, ?, ?, ?)', [$gang, $who, $me, time()]) !== 1) {
            gang_refuse('You are there already.');
        }
        return ['name' => $people[$who]['username'] ?? '', 'n' => (int)$db->value('SELECT COUNT(*) FROM `v4_gang_stood` WHERE `gang` = ? AND `userid` = ?', [$gang, $who], 0)];
    }, [$who]);
    if ($r['ok'] && $r['n'] === made_need($gang, $who)) {
        event_add($who, "They are all in the room, and it has gone quiet. <a href='yourgang.php?action=made'>Say it</a>.");
    }
    return $r;
}

/** Say the oath. */
function made_swear(int $gang, int $me): array
{
    global $db;
    $r = gang_act($gang, $me, 'member', function (array $g, array $people) use ($db, $gang, $me) {
        $row = made_row($gang, $me, true);
        if ($row === null || $row['state'] !== 'call') {
            gang_refuse($row !== null && $row['state'] === 'made' ? 'You have said it, and everybody heard.' : 'Nobody has been called in yet.');
        }
        $stood = $db->all('SELECT `s`.`witness`, `u`.`username` FROM `v4_gang_stood` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`witness` AND `u`.`gang` = `s`.`gang` WHERE `s`.`gang` = ? AND `s`.`userid` = ? ORDER BY `s`.`at`, `s`.`witness`', [$gang, $me]);
        if (count($stood) < made_need($gang, $me) && (int)$row['until'] > time()) {
            gang_refuse('Not to an empty room. Give them time to come.');
        }
        $h = table_house($gang, true);
        $oath = made_oath((string)($h['oath'] ?? ''), $gang);
        $db->exec("UPDATE `v4_gang_made` SET `state` = 'made', `made` = ?, `oath` = ? WHERE `gang` = ? AND `userid` = ?", [time(), implode('-', $oath), $gang, $me]);
        $sponsor = (int)$row['sponsor'] > 0 ? (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ? AND `gang` = ?', [(int)$row['sponsor'], $gang], '') : '';
        $name = $people[$me]['username'];
        house_note($gang, 'made', $me, $name, count($stood), $sponsor !== '' ? $sponsor : $h['barman']);
        if ($sponsor !== '') {
            house_note($gang, 'vouch', (int)$row['sponsor'], $sponsor, 0, $name);
        }
        gang_log($gang, gang_player_link($me, $name) . ' was made, with ' . yg_plural(count($stood), 'other', 'others') . ' in the room.');
        return ['name' => $name, 'gang' => gang_plain($g['gangNAME']), 'sponsor' => $sponsor !== '' ? $sponsor : $h['barman'], 'sponsor_id' => $sponsor !== '' ? (int)$row['sponsor'] : 0, 'stood' => $stood, 'oath' => $oath, 'test' => $row['test'], 'answer' => $row['answer'], 'house' => $h];
    });
    if ($r['ok']) {
        chat_notice("g{$gang}", text_from_html($r['name']) . ' was made.', 'made');
        wire_post('gang', $me, 'was made in ' . $r['gang']);
        foreach ($r['stood'] as $s) {
            event_add((int)$s['witness'], gang_player_link($me, $r['name']) . ' was made, and you were in the room.');
        }
    }
    return $r;
}

/** Everybody on their way in or in the middle of the room, with who is standing there: [[row + username, sponsor_name, stood => [[id, name], ...]], ...]. */
function made_others(int $gang): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT `m`.*, `u`.`username`, `u`.`daysingang`, `v`.`username` AS `sponsor_name` FROM `v4_gang_made` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` AND `u`.`gang` = `m`.`gang` LEFT JOIN `users` AS `v` ON `v`.`userid` = `m`.`sponsor` AND `v`.`gang` = `m`.`gang`
            WHERE `m`.`gang` = ? AND `m`.`state` <> 'made' ORDER BY `m`.`state` = 'call' DESC, `m`.`asked` LIMIT 40", [$gang]) as $m) {
        $out[(int)$m['userid']] = $m + ['stood' => []];
    }
    if (array_filter($out, fn (array $m): bool => $m['state'] === 'call')) {
        foreach ($db->all("SELECT `s`.`userid`, `s`.`witness`, `u`.`username` FROM `v4_gang_stood` AS `s` INNER JOIN `v4_gang_made` AS `m` ON `m`.`gang` = `s`.`gang` AND `m`.`userid` = `s`.`userid` AND `m`.`state` = 'call' INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`witness` AND `u`.`gang` = `s`.`gang` WHERE `s`.`gang` = ? ORDER BY `s`.`at`", [$gang]) as $s) {
            if (isset($out[(int)$s['userid']])) {
                $out[(int)$s['userid']]['stood'][] = ['id' => (int)$s['witness'], 'name' => $s['username']];
            }
        }
    }
    return $out;
}
