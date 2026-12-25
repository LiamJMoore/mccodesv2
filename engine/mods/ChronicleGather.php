<?php
declare(strict_types=1);

/**
 * LMCodes: going round the city for what belongs in its book (Chronicle.php). Every half hour the first page to ask sets it off,
 * after it has been sent, so nobody waits. Each part of the game is read from where it was left, a little over, because a line
 * can only be written once; a part that breaks is noted on the health page and tried again next time, and holds up nothing else.
 *
 * The first round after this came to the city reads everything there is, with the days it happened on. Where the game never kept
 * who was first at something, the book says that it does not know.
 */
const MCC_HISTORY_EVERY = 1800;
const MCC_HISTORY_OVER = 600;              // seconds read again each time, for what was being finished while we looked
const MCC_HISTORY_READ = 400;              // rows from one place in one round

/** Read one place from where it was left. $read is given that moment and returns how far it got, or null for all of it. */
function chronicle_source(string $name, int $now, callable $read): void
{
    global $db;
    backstage(function () use ($db, $name, $now, $read): void {
        $upto = (int)$db->value('SELECT `upto` FROM `v4_chronicle_read` WHERE `source` = ?', [$name], 0);
        $got = $read(max(0, $upto - MCC_HISTORY_OVER)) ?? $now;
        $db->run('INSERT INTO `v4_chronicle_read` (`source`, `upto`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `upto` = VALUES(`upto`)', [$name, max($upto, $got)]);
    });
}

/** How far a list that may have been cut short got: null when it was all of it. */
function chronicle_cut(array $rows, string $at): ?int
{
    return count($rows) < MCC_HISTORY_READ ? null : (int)end($rows)[$at] + MCC_HISTORY_OVER;
}

/** A first that is found by looking. Nothing is asked for one that is taken: $find is called only when it is open. */
function chronicle_find(string $what, callable $find): void
{
    if (in_array($what, chronicle_firsts_taken(), true)) {
        return;
    }
    $f = $find();
    if ($f !== null) {
        if (chronicle_add('first', $f[0], ['what' => $what] + ($f[2] ?? []), $f[1])) {
            $GLOBALS['mcc_firsts_taken'][] = $what;             // if not, it was somebody the book does not count, and the next one to do it is the first
        }
    }
}

/** Whoever began something that is still here: nobody by name (0) once their account is gone, so that what they began is written down all the same. */
function chronicle_founder(int $who): int
{
    global $db;
    return $db->value('SELECT 1 FROM `users` WHERE `userid` = ?', [$who]) === null ? 0 : $who;
}

function chronicle_with(int $others): string
{
    return $others < 1 ? '' : ' and ' . ($others === 1 ? 'one other' : ($others < 11 ? ['', '', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten'][$others] : $others) . ' others');
}

/** The first moment anybody came to live here: the first player who was not staff. 0 while there is nobody. */
function chronicle_opened(): array
{
    global $db;
    $r = $db->row('SELECT `userid`, `signedup` FROM `users` WHERE `user_level` = 1 AND `signedup` > 0' . cast_not_sql('`userid`') . ' ORDER BY `signedup`, `userid` LIMIT 1');
    return $r === null ? [0, 0] : [(int)$r['userid'], (int)$r['signedup']];
}

function chronicle_gather(?int $now = null): void
{
    global $db;
    $now ??= time();
    $votes = fn (int $n): string => number_format($n) . ($n === 1 ? ' vote' : ' votes');
    $a = fn (string $thing): string => (preg_match('/^[aeiou]/i', $thing) ? 'an ' : 'a ') . strtolower($thing);
    chronicle_firsts_taken(true);
    $mine = '`u`.`user_level` > 0' . staff_off_boards('u');         // people, not residents

    chronicle_source('opened', $now, function (int $since) use ($db, $now): ?int {
        [$who, $at] = chronicle_opened();
        if ($at === 0) {
            return 0;
        }
        if ($since === 0) {
            chronicle_add('opened', $who, [], $at);
        }
        // each year that is over gets a last line
        for ($y = max((int)date('Y', $at), (int)date('Y', $now) - 3); $y < (int)date('Y', $now); $y++) {
            $end = (int)strtotime(($y + 1) . '-01-01') - 1;
            if ($since > $end) {
                continue;
            }
            $came = (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `user_level` > 0 AND `signedup` BETWEEN ? AND ?' . cast_not_sql('`userid`'), [(int)strtotime("{$y}-01-01"), $end]);
            chronicle_add('year', 0, ['year' => $y, 'people' => $came === 1 ? 'One person' : ($came === 0 ? 'Nobody new' : number_format($came) . ' people'), 'lines' => 1 + (int)$db->value('SELECT COUNT(*) FROM `v4_chronicle` WHERE `yr` = ?', [$y])], $end);
        }
        return null;
    });

    chronicle_source('counters', $now, function (int $since) use ($db, $now, $mine): ?int {
        if ($since > 0) {
            return null;                                        // from here on they are noticed as they happen
        }
        foreach (chronicle_words()['firsts'] as $key => $f) {
            if (!isset($f[3])) {
                continue;
            }
            chronicle_find($key, function () use ($db, $f, $now, $mine): ?array {
                foreach (MCC_ACHIEVEMENTS as $ach => $m) {
                    if ($m['stat'] === $f[3] && $m['target'] === $f[4]) {
                        // two at the very same second were given for the past, all at once: nobody knows who of them was first
                        $r = $db->all("SELECT `m`.`userid`, `m`.`earned` FROM `v3_achievements` AS `m` INNER JOIN `users` AS `u` ON `u`.`userid` = `m`.`userid` WHERE `m`.`ach` = ? AND {$mine} ORDER BY `m`.`earned`, `m`.`userid` LIMIT 2", [$ach]);
                        if ($r !== [] && $r[0]['earned'] !== ($r[1]['earned'] ?? 0)) {
                            return [(int)$r[0]['userid'], (int)$r[0]['earned']];
                        }
                    }
                }
                $r = $db->all("SELECT `p`.`userid` FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`stat` = ? AND `p`.`amount` >= ? AND {$mine} LIMIT 2", [$f[3], $f[4]]);
                return $r === [] ? null : (count($r) === 1 ? [(int)$r[0]['userid'], $now] : [0, $now, ['late' => 1]]);
            });
        }
        foreach (['level', 'streak'] as $board) {
            $r = $db->row("SELECT `p`.`userid`, `p`.`amount` FROM `v3_progress` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`stat` = ? AND {$mine} ORDER BY `p`.`amount` DESC, `p`.`userid` LIMIT 1", [$board]);
            if ($r !== null && (int)$r['amount'] >= 12) {
                chronicle_best($board, (int)$r['amount'], (int)$r['userid'], [], $now);
            }
        }
        return null;
    });

    chronicle_source('hall', $now, function (int $since) use ($db, $votes): ?int {
        $list = $db->all('SELECT * FROM `v4_hall_terms` WHERE `userid` > 0 AND `userid` NOT IN (SELECT `userid` FROM `v4_residents`) AND `week` >= ? ORDER BY `week`, `city` LIMIT ' . MCC_HISTORY_READ, [turf_week($since)]);
        foreach ($list as &$t) {
            $t['at'] = (int)strtotime((string)$t['week']);         // 2026-W52 is its Monday
            $terms = (int)$db->value('SELECT COUNT(*) FROM `v4_hall_terms` WHERE `city` = ? AND `userid` = ? AND `week` <= ?', [$t['city'], $t['userid'], $t['week']]);
            $facts = ['city' => (int)$t['city'], 'votes' => $votes((int)$t['votes'])];
            chronicle_find('don', fn (): array => [(int)$t['userid'], $t['at'], $facts]);
            chronicle_add($terms > 1 ? 'donagain' : 'don', (int)$t['userid'], $facts + ['week' => $t['week'], 'terms' => $terms], $t['at']);
            (int)$t['votes'] < 5 || chronicle_best('votes', (int)$t['votes'], (int)$t['userid'], $facts, $t['at']);
            if ((int)$t['ousted'] > 0) {
                chronicle_add('ousted', (int)$t['userid'], ['city' => (int)$t['city'], 'week' => $t['week']], (int)$t['ousted']);
            }
        }
        unset($t);
        return chronicle_cut($list, 'at');
    });

    chronicle_source('wars', $now, function (int $since) use ($db): ?int {
        $list = $db->all('SELECT * FROM `v4_wars` WHERE `started` > ? OR `ended` > ? ORDER BY `id` LIMIT ' . MCC_HISTORY_READ, [$since, $since]);
        foreach ($list as $w) {
            if (resident_named(gang_plain($w['a_name'])) && resident_named(gang_plain($w['b_name']))) {
                continue;                                      // between themselves
            }
            $side = fn (string $x, string $y): array => ['id' => (int)$w['id'], 'a' => (int)$w[$x], 'an' => substr(gang_plain($w["{$x}_name"]), 0, 80), 'b' => (int)$w[$y], 'bn' => substr(gang_plain($w["{$y}_name"]), 0, 80)];
            chronicle_add('warbegan', 0, $side('a', 'b'), (int)$w['started']);
            if ($w['state'] === 'on' || (int)$w['ended'] === 0 || $w['how'] === 'off') {
                continue;                                      // still on, or called off as if it had not been
            }
            $facts = ($w['state'] === 'b' ? $side('b', 'a') : $side('a', 'b')) + ['score' => max($w['a_score'], $w['b_score']) . ' to ' . min($w['a_score'], $w['b_score']), 'days' => chronicle_span((int)$w['ended'] - (int)$w['started'])];
            chronicle_add($w['state'] === 'draw' ? 'wardraw' : ($w['how'] === 'surrender' ? 'wargave' : 'warwon'), 0, $facts, (int)$w['ended']);
            if ($w['state'] !== 'draw' && !resident_named($facts['an'])) {
                chronicle_find('warwon', fn (): array => [0, (int)$w['ended'], $facts]);
            }
        }
        return count($list) < MCC_HISTORY_READ ? null : (int)end($list)['started'] + MCC_HISTORY_OVER;
    });

    if (function_exists('siege_ground')) {                      // the nights gangs fight over a precinct
        chronicle_source('sieges', $now, function (int $since) use ($db): ?int {
            $list = $db->all("SELECT `id`, `precinct`, `city`, `a`, `b`, `a_name`, `b_name`, `winner`, `ended` FROM `v4_sieges` WHERE `ended` > ? AND `winner` IN ('a', 'b') ORDER BY `ended`, `id` LIMIT " . MCC_HISTORY_READ, [$since]);
            foreach ($list as $s) {
                [$x, $y] = $s['winner'] === 'a' ? ['a', 'b'] : ['b', 'a'];
                $name = fn (string $z): string => substr(gang_plain($s["{$z}_name"]), 0, 80);
                if ((int)$s[$x] === 0 || (resident_named($name($x)) && resident_named($name($y)))) {
                    continue;
                }
                chronicle_add('siege', 0, ['id' => (int)$s['id'], 'a' => (int)$s[$x], 'an' => $name($x), 'b' => (int)$s[$y], 'bn' => $name($y), 'city' => (int)$s['city'], 'place' => (string)(siege_ground((int)$s['precinct'])['name'] ?? 'a precinct')], (int)$s['ended']);
            }
            return chronicle_cut($list, 'ended');
        });
    }

    chronicle_source('crises', $now, function (int $since) use ($db): ?int {
        $list = $db->all("SELECT `id`, `what`, `ending`, `closed_at` FROM `v4_crises` WHERE `status` = 'over' AND `closed_at` > ? ORDER BY `closed_at`, `id` LIMIT " . MCC_HISTORY_READ, [$since]);
        foreach ($list as $c) {
            $book = crisis_book()[$c['what']] ?? null;
            $people = (int)$db->value('SELECT COUNT(*) FROM `v4_crisis_help` WHERE `crisis` = ? AND `effort` > 0' . cast_not_sql('`userid`'), [$c['id']]);
            if ($book === null || $people === 0) {
                continue;                                      // nobody was here to see it
            }
            $led = $people < 2 ? 0 : (int)$db->value('SELECT `userid` FROM `v4_crisis_help` WHERE `crisis` = ?' . cast_not_sql('`userid`') . ' ORDER BY `effort` DESC, `last_at` LIMIT 1', [$c['id']], 0);
            $facts = ['id' => (int)$c['id'], 'name' => $book['name'], 'end' => (string)($book['ends'][$c['ending']][0] ?? 'nothing much'), 'people' => $people];
            chronicle_add($led > 0 ? 'crisisled' : 'crisis', $led, $facts, (int)$c['closed_at']);
            if ($led > 0) {
                chronicle_find('crisis', fn (): array => [$led, (int)$c['closed_at'], ['name' => $book['name']]]);
            }
            $people < 5 || chronicle_best('crisis', $people, 0, ['name' => $book['name']], (int)$c['closed_at']);
        }
        return chronicle_cut($list, 'closed_at');
    });

    chronicle_source('affairs', $now, function (int $since) use ($db): ?int {
        [, $from] = chronicle_opened();
        foreach ($db->all('SELECT `month`, `arc`, `ending`, `city` FROM `v4_living_history` WHERE `month` >= ? ORDER BY `month` LIMIT 60', [date('Y-m', max($from, $since - 40 * 86400))]) as $m) {
            $arc = living_arcs()[$m['arc']] ?? null;
            if ($arc !== null && $from > 0) {
                chronicle_add('affair', 0, ['month' => $m['month'], 'title' => $arc['title'], 'end' => (string)$arc['ends'][$m['ending']]['name'], 'city' => (int)$m['city']], min(time(), (int)strtotime($m['month'] . '-01 +1 month') - 1));
            }
        }
        return null;
    });

    chronicle_source('wanted', $now, function (int $since) use ($db): ?int {
        $list = $db->all("SELECT `id`, `villain`, `city`, `status`, `ended`, `last_hit` FROM `v4_wanted` WHERE `status` <> 'open' AND `ended` > ? ORDER BY `ended`, `id` LIMIT " . MCC_HISTORY_READ, [$since]);
        foreach ($list as $b) {
            $people = (int)$db->value('SELECT COUNT(*) FROM `v4_wanted_hits` AS `x` INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` WHERE `x`.`boss` = ? AND `u`.`user_level` > 0' . cast_not_sql(), [$b['id']]);
            if (!isset(MCC_WANTED[$b['villain']]) || $people === 0) {
                continue;
            }
            $facts = ['id' => (int)$b['id'], 'name' => wanted_name($b), 'city' => (int)$b['city']];
            $b['status'] === 'fallen' ? chronicle_add('fallen', (int)$b['last_hit'], $facts, (int)$b['ended']) : chronicle_add('escaped', 0, $facts, (int)$b['ended']);
            if ($people > 4) {
                chronicle_best('hunt', $people, 0, $facts, (int)$b['ended']);
            }
        }
        return chronicle_cut($list, 'ended');
    });

    chronicle_source('scores', $now, function (int $since) use ($db): ?int {
        $list = $db->all("SELECT `id`, `job`, `leader`, `result`, `ended` FROM `v4_scores` WHERE `state` = 'done' AND `touched` > ? AND `ended` > ? ORDER BY `ended`, `id` LIMIT " . MCC_HISTORY_READ, [$since, $since]);
        foreach ($list as $s) {
            $r = json_decode((string)$s['result'], true) ?: [];
            if ((int)($r['grade'] ?? 0) < 3) {
                continue;
            }
            $facts = ['id' => (int)$s['id'], 'place' => score_place($s['job'])['name'], 'total' => (int)$r['total'], 'with' => chronicle_with(count($r['players'] ?? [1]) - 1)];
            chronicle_add('score', (int)$s['leader'], $facts, (int)$s['ended']);
            chronicle_best('job', (int)$r['total'], (int)$s['leader'], ['place' => $facts['place']], (int)$s['ended']);
        }
        foreach ($db->all('SELECT * FROM `v4_score_first` ORDER BY `at`') as $f) {
            $p = score_place($f['job']);
            chronicle_find("score-{$f['job']}", fn (): array => [(int)$f['userid'], (int)$f['at'], ['place' => $p['name'], 'trophy' => $p['trophy'][0] ?? 'the best thing in it']]);
        }
        return chronicle_cut($list, 'ended');
    });

    chronicle_source('heists', $now, function (int $since) use ($db): ?int {
        $list = $db->all("SELECT `h`.`id`, `h`.`job`, `h`.`leader`, `h`.`take`, `h`.`ended`, (SELECT COUNT(*) FROM `v4_heist_crew` WHERE `heist` = `h`.`id` AND `userid` > 0) AS `n` FROM `v4_heists` AS `h` WHERE `h`.`state` = 'won' AND `h`.`touched` > ? AND `h`.`ended` > ? ORDER BY `h`.`ended`, `h`.`id` LIMIT " . MCC_HISTORY_READ, [$since, $since]);
        foreach ($list as $j) {
            $name = MCC_HEIST_JOBS[$j['job']]['name'] ?? 'one last place';
            chronicle_add('heist', (int)$j['leader'], ['id' => (int)$j['id'], 'job' => $name, 'total' => (int)$j['take'], 'with' => chronicle_with((int)$j['n'] - 1)], (int)$j['ended']);
            chronicle_best('job', (int)$j['take'], (int)$j['leader'], ['place' => $name], (int)$j['ended']);
        }
        return chronicle_cut($list, 'ended');
    });

    chronicle_source('legends', $now, function (int $since) use ($db): ?int {
        $list = $db->all("SELECT `l`.`id`, `l`.`what`, `l`.`who`, `l`.`whom`, `l`.`at`, `a`.`legend` FROM `v4_arms` AS `a` INNER JOIN `v4_arms_log` AS `l` ON `l`.`piece` = `a`.`id` WHERE `a`.`legend` <> '' AND `l`.`what` IN ('claimed', 'took') AND `l`.`at` > ? ORDER BY `l`.`at`, `l`.`id` LIMIT " . MCC_HISTORY_READ, [$since]);
        foreach ($list as $l) {
            $name = MCC_ARMS_LEGENDS[$l['legend']]['name'] ?? 'one of the eight';
            chronicle_find('legend', fn (): array => [(int)$l['who'], (int)$l['at'], ['name' => $name]]);
            chronicle_add($l['what'] === 'took' ? 'legend' : 'found', (int)$l['who'], ['id' => (int)$l['id'], 'name' => $name, 'from' => (int)$l['whom']], (int)$l['at']);
        }
        return chronicle_cut($list, 'at');
    });

    chronicle_source('elders', $now, function (int $since) use ($db): ?int {
        $list = $db->all('SELECT `id`, `userid`, `name`, `level`, `retired` FROM `v4_family_elders` WHERE `undone` = 0 AND `retired` > ? ORDER BY `retired`, `id` LIMIT ' . MCC_HISTORY_READ, [$since]);
        foreach ($list as $x) {
            $facts = ['id' => (int)$x['id'], 'name' => $x['name'], 'level' => (int)$x['level']];
            chronicle_find('family', fn (): array => [(int)$x['userid'], (int)$x['retired'], $facts]);
            chronicle_add('retired', (int)$x['userid'], $facts, (int)$x['retired']);
        }
        return chronicle_cut($list, 'retired');
    });

    chronicle_source('contests', $now, function (int $since) use ($db): ?int {
        $list = $db->all('SELECT `w`.`contest`, `w`.`userid`, `w`.`at`, `c`.`name` FROM `v4_contest_wins` AS `w` INNER JOIN `v4_contests` AS `c` ON `c`.`id` = `w`.`contest` WHERE `w`.`place` = 1 AND `w`.`at` > ? ORDER BY `w`.`at` LIMIT ' . MCC_HISTORY_READ, [$since]);
        foreach ($list as $c) {
            chronicle_add('contest', (int)$c['userid'], ['id' => (int)$c['contest'], 'name' => html_entity_decode((string)$c['name'], ENT_QUOTES, 'ISO-8859-1')], (int)$c['at']);
        }
        return chronicle_cut($list, 'at');
    });

    chronicle_source('weeks', $now, function (int $since) use ($db, $now): ?int {       // the weekly ladder's best
        ladder_keep($now);
        $list = $db->all('SELECT `w`.`week`, `w`.`userid`, `w`.`points`, `w`.`kept`, (SELECT COUNT(*) FROM `v4_ladder_wins` AS `b` WHERE `b`.`userid` = `w`.`userid` AND `b`.`top` = 1 AND `b`.`week` <= `w`.`week`) AS `times`
            FROM `v4_ladder_wins` AS `w` WHERE `w`.`top` = 1 AND `w`.`kept` > ? ORDER BY `w`.`kept`, `w`.`week` LIMIT ' . MCC_HISTORY_READ, [$since]);
        foreach ($list as $w) {
            chronicle_add((int)$w['times'] > 1 ? 'weekagain' : 'week', (int)$w['userid'], ['week' => $w['week'], 'points' => (int)$w['points'], 'times' => (int)$w['times']], ladder_week_ends((string)$w['week'])[1] - 1);
        }
        return chronicle_cut($list, 'kept');
    });

    chronicle_source('works', $now, function (int $since) use ($db): ?int {
        foreach ($db->all('SELECT `id`, `kind`, `name`, `city`, `founder`, `opened` FROM `v4_works` WHERE `opened` > ? ORDER BY `opened` LIMIT 100', [$since]) as $w) {
            $facts = ['id' => (int)$w['id'], 'name' => 'The ' . $w['name'] . ' ' . (MCC_WORKS[$w['kind']]['name'] ?? ''), 'city' => (int)$w['city']];
            $who = chronicle_founder((int)$w['founder']);
            chronicle_find('work', fn (): array => [$who, (int)$w['opened'], $facts]);
            chronicle_add('work', $who, $facts, (int)$w['opened']);
        }
        return null;
    });

    chronicle_source('draws', $now, function (int $since) use ($db): ?int {
        foreach ($db->all('SELECT `day`, `pot`, `winner` FROM `v3_lotto_draws` WHERE `winner` > 0 AND `day` >= ? ORDER BY `day` LIMIT ' . MCC_HISTORY_READ, [date('Y-m-d', $since)]) as $d) {
            chronicle_best('draw', (int)$d['pot'], (int)$d['winner'], [], (int)strtotime((string)$d['day']) + 86399 < $now ? (int)strtotime((string)$d['day']) + 86399 : $now);
        }
        return null;
    });

    // ---- the firsts that are found by looking
    backstage(function () use ($db, $now, $mine, $a): void {
        chronicle_find('gang', function () use ($db, $now, $mine): ?array {
            foreach ($db->all("SELECT `g`.`gangID`, `g`.`gangNAME`, `g`.`gangPRESIDENT` FROM `gangs` AS `g` INNER JOIN `users` AS `u` ON `u`.`userid` = `g`.`gangPRESIDENT` WHERE {$mine} AND `g`.`gangID` NOT IN (SELECT `gang` FROM `v4_resident_gangs`) ORDER BY `g`.`gangID` LIMIT 50") as $g) {
                $name = gang_plain($g['gangNAME']);
                $said = $db->row("SELECT `userid`, `at` FROM `v4_wire` WHERE `kind` = 'gang' AND `text` = ? ORDER BY `id` LIMIT 1", [substr("founded a gang: {$name}", 0, 200)]);
                $who = chronicle_founder((int)($said['userid'] ?? $g['gangPRESIDENT']));
                if ($who === 0 || $db->value("SELECT 1 FROM `users` AS `u` WHERE `u`.`userid` = ? AND {$mine}", [$who]) !== null) {
                    return [$who, (int)($said['at'] ?? $now), ['gang' => (int)$g['gangID'], 'gangn' => substr($name, 0, 80)]];
                }
            }
            return null;                                       // or whoever began it is somebody the book does not count
        });
        $firm = fn (string $more, array $with) => $db->row("SELECT `f`.`id`, `f`.`name`, `f`.`kind`, `f`.`owner`, `f`.`opened` FROM `v4_firms` AS `f` INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`owner` WHERE {$mine}{$more} ORDER BY `f`.`opened`, `f`.`id` LIMIT 1", $with);
        $tell = fn (?array $f): ?array => $f === null || !isset(MCC_FIRMS[$f['kind']]) ? null : [(int)$f['owner'], (int)$f['opened'], ['firm' => (int)$f['id'], 'firmn' => $f['name'], 'a' => $a(MCC_FIRMS[$f['kind']]['name'])]];
        chronicle_find('firm', fn (): ?array => $tell($firm('', [])));
        if (in_array('firm', chronicle_firsts_taken(), true)) {
            $have = array_column($db->all('SELECT DISTINCT `kind` FROM `v4_firms` WHERE `owner` IS NOT NULL'), 'kind');
            foreach ($have as $kind) {
                if ((int)(MCC_FIRMS[$kind]['class'] ?? 1) > 1) {               // the big ones have a line each
                    chronicle_find("firm-{$kind}", fn (): ?array => $tell($firm(' AND `f`.`kind` = ?', [$kind])));
                }
            }
        }
        $own = fn (string $table, string $at): callable => function () use ($db, $table, $at, $mine): ?array {
            $r = $db->row("SELECT `x`.`userid`, `x`.`name`, `x`.`{$at}` AS `at` FROM `{$table}` AS `x` INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` WHERE `x`.`{$at}` > 0 AND {$mine} ORDER BY `x`.`{$at}` LIMIT 1");
            return $r === null ? null : [(int)$r['userid'], (int)$r['at'], ['name' => $r['name']]];
        };
        chronicle_find('club', $own('v4_clubs', 'opened'));
        chronicle_find('island', $own('v4_islands', 'bought'));
        chronicle_find('wedding', function () use ($db, $mine): ?array {
            $r = $db->row("SELECT `x`.`userid`, `x`.`spouse`, `x`.`since` FROM `v3_spouses` AS `x` INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` WHERE {$mine} ORDER BY `x`.`since`, `x`.`userid` LIMIT 1");
            return $r === null ? null : [(int)$r['userid'], (int)$r['since'], ['other' => (int)$r['spouse']]];
        });
    });
}

/** Everything this part of the game does by the clock. One page claims the moment; true if it was this one. $early: seconds before it is due will do. */
function chronicle_round(?int $now = null, int $early = 0): bool
{
    global $db, $set;
    $now ??= time();
    $was = (string)$db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_history_due'", [], (string)PHP_INT_MAX);
    if ((int)$was - $early > $now || $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_history_due' AND `conf_value` = ?", [(string)($now + MCC_HISTORY_EVERY), $was]) !== 1) {
        return false;
    }
    $set['engine_history_due'] = (string)($now + MCC_HISTORY_EVERY);
    backstage(fn () => founders_round($now));
    chronicle_gather($now);
    backstage(fn () => invites_round($now));
    return true;
}

/** Hangs on the skyline's list, which is asked on every page, and never says anything there. */
function chronicle_clock(array $ir): string
{
    if (time() >= (int)($GLOBALS['set']['engine_history_due'] ?? PHP_INT_MAX)) {
        register_shutdown_function(fn () => backstage(fn () => chronicle_round()));       // when the page has been sent
    }
    return '';
}

/** Somebody is reading: the next reader finds it fresh, if the last round was more than five minutes ago. */
function chronicle_soon(): void
{
    if (time() >= (int)($GLOBALS['set']['engine_history_due'] ?? PHP_INT_MAX) - MCC_HISTORY_EVERY + 300) {
        register_shutdown_function(fn () => backstage(fn () => chronicle_round(null, MCC_HISTORY_EVERY - 300)));
    }
}
$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'chronicle_clock');
