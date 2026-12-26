<?php
declare(strict_types=1);

/**
 * LMCodes: the chosen one. An administrator picks one resident, and from then on their life is written down as they live it (the Hand's room, staff_god.php?at=chosen).
 *
 * WHAT IT DOES TO THEM. Nothing at all, except that they stay: while a row of v4_god_chosen is open, MCC_RESIDENT_GO_SQL (Residents.php) keeps the city from sending them away to make room, and them from hanging up their coat. They can be sent down or flooded out like anybody. Nobody but
 * administrators is told, and nothing in the city says it.
 *
 * HOW IT IS DONE. A house step (god_watch()) sets down how they stand every four hours, in v4_god_looks. What they did in between is read from the books the city keeps anyway, and only when somebody opens the page
 * (god_life(), which does it for any resident, chosen or not); what no book has, such as a new level or a thinner wallet, is seen by holding two looks side by side.
 *
 * WHEN IT ENDS. After MCC_CHOSEN_DAYS, when somebody else is chosen or nobody is, when they leave, and when the city is told to have no residents: whoever is watched would otherwise be the last to go, and stay.
 */
const MCC_CHOSEN_EVERY = 900;              // seconds between two questions whether there is anything to do
const MCC_CHOSEN_LOOK = 4 * 3600;          // between two looks
const MCC_CHOSEN_DAYS = 90;
const MCC_CHOSEN_KEEP = [600, 3];          // looks kept of one watch, which is all of them, and watches whose looks are kept
const MCC_CHOSEN_POINTS = 120;             // points of a chart, at most
const MCC_CHOSEN_SEEN = 90;                // looks held side by side for one page
const MCC_CHOSEN_MOVE = [5000, 150, 60];   // money that somebody notices: from this much, when it is so many percent of what it was, up or down
/** What a line is about, so that one thing is told once: kinds of the city's books, and of the looks. */
const MCC_LIFE_ALIKE = ['gang' => 'gang', 'picked' => 'gang', 'taken' => 'gang', 'firm' => 'firm', 'hall' => 'hall', 'house' => 'house', 'wed' => 'wed', 'parted' => 'wed', 'heir' => 'heir', 'jail' => 'jail', 'fell' => 'jail', 'feud' => 'fight', 'fight' => 'fight', 'rose' => 'level', 'gone' => 'gone'];
/** Lines of the record that a life has in words of its own, under another heading: their kind => what the line in the life is about. */
const MCC_LIFE_TWICE = ['heir' => ['heir', 'gang'], 'sentdown' => ['jail'], 'house' => ['house']];
const MCC_LIFE_ICONS = ['gang' => 'flag', 'picked' => 'flag', 'taken' => 'flag', 'chair' => 'flag', 'firm' => 'briefcase', 'job' => 'briefcase', 'hall' => 'hall', 'house' => 'home', 'wed' => 'heart', 'parted' => 'heart', 'heir' => 'key', 'jail' => 'lock', 'fell' => 'lock', 'hot' => 'mask', 'robbery' => 'mask',
    'feud' => 'fist', 'fight' => 'fist', 'rival' => 'fist', 'rose' => 'medal', 'level' => 'medal', 'want' => 'target', 'contract' => 'target', 'luck' => 'star', 'trade' => 'cart', 'price' => 'cart', 'rich' => 'gold', 'poor' => 'gold', 'bed' => 'cross', 'ill' => 'cross', 'city' => 'map', 'power' => 'poll', 'king' => 'poll',
    'harrow' => 'vault', 'god' => 'eye', 'gone' => 'user'];

/* ---- who it is ---- */

/** The chosen one: id (of the watch), userid, since, looked, staff, name and was (how they stood when they were chosen, as god_picture() has it), or null. Asked once a request; $fresh asks again. */
function god_chosen(bool $fresh = false): ?array
{
    global $db;
    if ($fresh || !array_key_exists('mcc_god_chosen', $GLOBALS)) {
        $c = $db->row('SELECT `c`.`id`, `c`.`userid`, `c`.`since`, `c`.`looked`, `c`.`staff`, `c`.`pic_was`, `u`.`username` FROM `v4_god_chosen` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` WHERE `c`.`slot` = 1');
        $GLOBALS['mcc_god_chosen'] = $c === null ? null : array_map(intval(...), array_diff_key($c, ['pic_was' => 1, 'username' => 1])) + ['name' => resident_plain((string)($c['username'] ?? 'Somebody who has left')), 'was' => firm_unpack_st((string)$c['pic_was'])];
    }
    return $GLOBALS['mcc_god_chosen'];
}

/** Watch this one from now on, and nobody else. $staff: the administrator. ok, and why not; or id (of the watch), name and said. */
function god_choose(int $id, int $staff): array
{
    global $db;
    $pic = god_one($id) === null ? [] : god_picture($id);
    if (!$pic) {
        return ['ok' => false, 'why' => 'Only a resident who is in the city can be chosen. A player is nobody\'s to watch.'];
    }
    if (resident_settings()['target'] === 0) {
        return ['ok' => false, 'why' => 'The city has been told to do without residents, and they are leaving. There would be nobody to watch before long.'];
    }
    return string_alone(function () use ($db, $id, $staff, $pic): array {
        $now = time();
        $did = $db->transaction(function () use ($db, $id, $staff, $pic, $now): array {
            $is = $db->row('SELECT `id`, `userid` FROM `v4_god_chosen` WHERE `slot` = 1 FOR UPDATE');
            if ($is !== null && (int)$is['userid'] === $id) {
                return ['ok' => false, 'why' => "{$pic['name']} is the chosen one already."];
            }
            if (god_one($id, true) === null) {
                return ['ok' => false, 'why' => "{$pic['name']} has just left the city."];
            }
            $is === null || god_chosen_ends((int)$is['id'], (int)$is['userid'], 'other', $now);
            $c = $db->insert('v4_god_chosen', ['slot' => 1, 'userid' => $id, 'since' => $now, 'staff' => $staff, 'looked' => $now, 'pic_was' => firm_pack($pic), 'pic_now' => '']);
            god_look($c, $pic, $now);
            staff_log("The Hand: chose {$pic['name']}, whose life is set down from here on");
            return ['ok' => true, 'id' => $c, 'name' => $pic['name'], 'said' => god_line('chosen', 'chose', (string)$c, ['name' => $pic['name']])];
        });
        god_chosen(true);
        return $did;
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** Watch nobody. null when it is done, or why not. */
function god_unchoose(int $staff): ?string
{
    global $db;
    return string_alone(function () use ($db): ?string {
        $no = $db->transaction(function () use ($db): ?string {
            $is = $db->row('SELECT `id`, `userid` FROM `v4_god_chosen` WHERE `slot` = 1 FOR UPDATE');
            if ($is === null) {
                return 'Nobody is chosen at the moment.';
            }
            god_chosen_ends((int)$is['id'], (int)$is['userid'], 'stop', time());
            staff_log('The Hand: let go of ' . resident_plain(resident_user_name((int)$is['userid'])) . ', who was the chosen one');
            return null;
        });
        god_chosen(true);
        return $no;
    }, 'The residents are busy. Try again in a moment.');
}

/** That was the watch. $how: over (it was long enough), other (somebody else is chosen), stop, empty (the city is to have no residents), gone. */
function god_chosen_ends(int $c, int $id, string $how, int $now): void
{
    global $db;
    $db->exec('UPDATE `v4_god_chosen` SET `slot` = NULL, `ended` = ?, `how` = ?, `pic_now` = ? WHERE `id` = ? AND `ended` = 0', [$now, $how, $how === 'gone' ? '' : firm_pack(god_picture($id)), $c]);
    unset($GLOBALS['mcc_god_chosen']);
}

/* ---- the watch ---- */

/** Set down how they stand. $pic: god_picture(). */
function god_look(int $c, array $pic, int $now): void
{
    global $db;
    $db->run('INSERT IGNORE INTO `v4_god_looks` (`chosen`, `at`, `money`, `level`, `clout`, `city`, `pic`) VALUES (?, ?, ?, ?, ?, ?, ?)', [$c, $now, god_money($pic), $pic['level'], $pic['clout'], $pic['location'], firm_pack(['at' => $now] + $pic)]);
}

/** All they have: in the pocket, and what they have put by or what that is worth in companies, whichever is more. */
function god_money(array $pic): int
{
    return (int)$pic['money'] + max((int)$pic['saved'], (int)$pic['worth']);
}

/** The condition under which the chosen one, `c`, needs looking after: a look is due, it has been long enough, they have gone or the city is to be empty. */
function god_watch_due(int $now): bool
{
    global $db;
    return $db->value("SELECT 1 FROM `v4_god_chosen` AS `c` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `c`.`userid` WHERE `c`.`slot` = 1 AND (`c`.`looked` <= ? OR `c`.`since` <= ? OR COALESCE(`r`.`state`, 0) <> 1
        OR COALESCE((SELECT `s`.`conf_value` FROM `settings` AS `s` WHERE `s`.`conf_name` = 'resident_target' LIMIT 1), '0') = '0')", [$now - MCC_CHOSEN_LOOK, $now - MCC_CHOSEN_DAYS * 86400]) !== null;
}

/** The house step: end the watch if there is a reason to, or set down how they stand if it is time. Once a day old looks are cleared away. What it did: '', 'look', or how the watch ended. */
function god_watch(array &$m, ?int $now = null): string
{
    global $db;
    $now ??= time();
    if (($m['godwatch'] ?? '') !== date('z', $now)) {
        $m['godwatch'] = date('z', $now);
        god_watch_tidy();
    }
    return $db->transaction(function () use ($db, $now): string {
        $c = $db->row('SELECT `id`, `userid`, `since`, `looked` FROM `v4_god_chosen` WHERE `slot` = 1 FOR UPDATE');
        if ($c === null) {
            return '';
        }
        $pic = resident_is((int)$c['userid']) ? god_picture((int)$c['userid']) : [];
        $how = match (true) {
            !$pic => 'gone',
            resident_settings()['target'] === 0 => 'empty',
            (int)$c['since'] <= $now - MCC_CHOSEN_DAYS * 86400 => 'over',
            default => '',
        };
        if ($how !== '') {
            god_chosen_ends((int)$c['id'], (int)$c['userid'], $how, $now);
            return $how;
        }
        if ((int)$c['looked'] > $now - MCC_CHOSEN_LOOK) {
            return '';
        }
        god_look((int)$c['id'], $pic, $now);
        $db->exec('UPDATE `v4_god_chosen` SET `looked` = ? WHERE `id` = ?', [$now, (int)$c['id']]);
        return 'look';
    });
}

/** Looks of watches long over go, and so does what is more than one watch can have. */
function god_watch_tidy(): void
{
    global $db;
    [$most, $watches] = MCC_CHOSEN_KEEP;
    $ids = array_map(intval(...), array_column($db->all('SELECT `id` FROM `v4_god_chosen` ORDER BY `id` DESC LIMIT ' . $watches), 'id'));
    if (!$ids) {
        return;
    }
    $db->exec('DELETE FROM `v4_god_looks` WHERE `chosen` < ? LIMIT 2000', [min($ids)]);
    $from = $db->value('SELECT `at` FROM `v4_god_looks` WHERE `chosen` = ? ORDER BY `at` DESC LIMIT 1 OFFSET ' . ($most - 1), [$ids[0]]);
    $from === null || $db->exec('DELETE FROM `v4_god_looks` WHERE `chosen` = ? AND `at` < ?', [$ids[0], (int)$from]);
}

resident_house_step('godwatch', MCC_CHOSEN_EVERY, function (array &$m): void {
    god_watch($m);
}, fn (array $m): bool => ($m['godwatch'] ?? '') !== date('z') || god_watch_due(time()));

resident_on_depart(function (int $id): void {
    global $db;
    if ($db->exec("UPDATE `v4_god_chosen` SET `slot` = NULL, `ended` = ?, `how` = 'gone' WHERE `userid` = ? AND `ended` = 0", [time(), $id]) > 0) {
        unset($GLOBALS['mcc_god_chosen']);
    }
});

/* ---- a life, as it is lived ---- */

/**
 * What one resident has done since $since, newest first, $most lines: [at, kind, text (a sentence, plain text), who (whom it is about besides them, or 0), icon]. For any resident; whoever has been chosen
 * has more, because somebody was looking. Six queries, all by key.
 */
function god_life(int $id, int $since, int $most = 40): array
{
    global $db;
    $lines = [];
    $put = function (int $at, string $kind, string $text, int $who, ?string $about = null) use (&$lines): bool {
        $about ??= MCC_LIFE_ALIKE[$kind] ?? $kind;
        $text = trim(resident_plain((string)preg_replace('/ \(residents?\)/', '', $text)));
        if ($text === '') {
            return false;
        }
        foreach ($lines as $l) {                                         // the same thing out of two books, which were written within a second of each other
            if (abs($l['at'] - $at) <= 2 && ($l['about'] === $about || strcasecmp(rtrim($l['text'], '.'), rtrim($text, '.')) === 0) && ($l['who'] === $who || $l['who'] === 0 || $who === 0)) {
                return false;
            }
        }
        $lines[] = ['at' => $at, 'kind' => $kind, 'text' => ucfirst(rtrim($text, '. ')) . '.', 'who' => $who, 'icon' => MCC_LIFE_ICONS[$kind] ?? 'star', 'about' => $about];
        return true;
    };
    // what they would remember
    foreach ($db->all('SELECT `at`, `kind`, `other`, `text` FROM `v4_life_lines` WHERE `userid` = ? AND `at` >= ? ORDER BY `id` DESC LIMIT ' . $most, [$id, $since]) as $l) {
        $put((int)$l['at'], (string)$l['kind'], (string)$l['text'], (int)$l['other']);
    }
    // what was said of them, and by whom
    $of = fn (string $me): string => "(SELECT `at`, `kind`, `a`, `b`, `text` FROM `v4_resident_news` WHERE `{$me}` = ? AND `at` >= ? ORDER BY `at` DESC LIMIT {$most})";
    foreach ($db->all('SELECT `n`.*, `u`.`username` FROM (' . $of('a') . ' UNION ALL ' . $of('b') . ') AS `n` LEFT JOIN `users` AS `u` ON `u`.`userid` = `n`.`a`', [$id, $since, $id, $since]) as $n) {
        $mine = (int)$n['a'] === $id;
        $put((int)$n['at'], (string)$n['kind'], ($mine ? '' : ($n['username'] ?? 'Somebody') . ' ') . preg_replace('/^is (?!now )/', 'was ', life_past((string)$n['text'])), $mine ? (int)$n['b'] : (int)$n['a']);
    }
    foreach ($db->all('SELECT `at`, `field`, `kind`, `other`, `gang`, `line` FROM `v4_power_log` WHERE `who` = ? AND `at` >= ? ORDER BY `at` DESC LIMIT ' . $most, [$id, $since]) as $p) {
        $twice = MCC_LIFE_TWICE[$p['kind']] ?? [];
        if ($twice && array_filter($lines, fn (array $l): bool => in_array($l['about'], $twice, true) && abs($l['at'] - (int)$p['at']) <= 2)) {
            continue;
        }
        $put((int)$p['at'], $p['field'] === 'city' ? 'power' : (string)$p['field'], (string)$p['line'], (int)$p['other']);
    }
    // whom they have fought, as far as it goes: the last time with each
    $tie = fn (string $me, string $you): string => "(SELECT `{$you}` AS `x`, `won_{$me}` AS `won`, `won_{$you}` AS `lost`, `kind`, `at` FROM `v4_resident_ties` WHERE `{$me}` = ? AND `at` >= ? ORDER BY `at` DESC LIMIT 6)";
    foreach ($db->all('SELECT `t`.*, `u`.`username` FROM (' . $tie('a', 'b') . ' UNION ALL ' . $tie('b', 'a') . ') AS `t` INNER JOIN `users` AS `u` ON `u`.`userid` = `t`.`x`', [$id, $since, $id, $since]) as $t) {
        if ((int)$t['won'] + (int)$t['lost'] > 0) {
            $put((int)$t['at'], 'fight', god_line('chosen', $t['kind'] === 'feud' ? 'feud' : 'fought', "{$id}/{$t['x']}/{$t['at']}", ['them' => $t['username'], 'won' => $t['won'], 'lost' => $t['lost']]), (int)$t['x']);
        }
    }
    // what was done to them from this room
    $act = fn (string $me): string => "(SELECT `id` FROM `v4_god_acts` WHERE `{$me}` = ? ORDER BY `id` DESC LIMIT 8)";
    foreach ($db->all('SELECT `b`.`id`, `b`.`at`, `b`.`who`, `b`.`line` FROM (' . $act('who') . ' UNION ' . $act('other') . ") AS `a` INNER JOIN `v4_god_beats` AS `b` ON `b`.`act` = `a`.`id` WHERE `b`.`at` >= ? ORDER BY `b`.`id` DESC LIMIT {$most}", [$id, $id, $since]) as $b) {
        $put((int)$b['at'], 'god', (string)$b['line'], (int)$b['who'], 'god/' . $b['id']);
    }
    // and what nobody wrote down
    $was = null;
    foreach (array_reverse($db->all('SELECT `l`.`at`, `l`.`pic` FROM `v4_god_chosen` AS `c` INNER JOIN `v4_god_looks` AS `l` ON `l`.`chosen` = `c`.`id` WHERE `c`.`userid` = ? AND `l`.`at` >= ? ORDER BY `l`.`at` DESC LIMIT ' . MCC_CHOSEN_SEEN, [$id, $since])) as $l) {
        $is = firm_unpack_st((string)$l['pic']);
        foreach ($was === null || !$is ? [] : god_changes($was, $is) as $kind => [$about, $key, $with, $who]) {
            $told = array_filter($lines, fn (array $o): bool => $o['about'] === $about && $o['at'] > $was['at'] && $o['at'] <= $is['at'] + 2);
            $told || $put((int)$l['at'], $kind, god_line('chosen', $key, "{$id}/{$l['at']}", $with), $who, $about);
        }
        $was = $is ?: $was;
    }
    usort($lines, fn (array $a, array $b): int => $b['at'] <=> $a['at']);
    return array_map(fn (array $l): array => array_diff_key($l, ['about' => 1]), array_slice($lines, 0, $most));
}

/** What is different between two looks at one life: kind => [what it is about (MCC_LIFE_ALIKE), the words for it, the names in them, who else]. */
function god_changes(array $was, array $is): array
{
    [$old, $new] = [god_money($was), god_money($is)];
    [$least, $up, $down] = MCC_CHOSEN_MOVE;
    $n = fn (string $k): array => [(int)($was[$k] ?? 0), (int)($is[$k] ?? 0)];
    $out = [];
    if ($n('level')[1] > $n('level')[0]) {
        $out['level'] = ['level', 'level', ['n' => $is['level']], 0];
    }
    if ($is['location'] !== $was['location']) {
        $out['city'] = ['city', $is['location'] === $is['home'] ? 'came_home' : 'went', ['city' => $is['city_name']], 0];
    }
    if ($is['home'] !== $was['home']) {
        $out['home'] = ['home', 'home', ['city' => $is['home_name']], 0];
    }
    if ($new >= $least && $new * 100 >= $old * $up) {
        $out['rich'] = ['money', 'rich', ['sum' => money_formatter($new), 'was' => money_formatter($old)], 0];
    } elseif ($old >= $least && $new * 100 <= $old * $down) {
        $out['poor'] = ['money', 'poor', ['sum' => money_formatter($new), 'was' => money_formatter($old)], 0];
    }
    if ($is['gang'] !== $was['gang']) {
        $out['gang'] = ['gang', $is['gang'] > 0 ? 'gang_in' : 'gang_out', ['gang' => resident_plain($is['gang'] > 0 ? $is['gang_name'] : $was['gang_name'])], 0];
    } elseif ($is['chair'] !== $was['chair']) {
        $out['chair'] = ['gang', $is['chair'] ? 'chair_in' : 'chair_out', ['gang' => resident_plain($is['gang_name'])], 0];
    }
    if ($is['job'] !== $was['job']) {
        $out['job'] = ['firm', $is['job'] > 0 ? 'job_in' : 'job_out', ['firm' => resident_plain($is['job'] > 0 ? $is['job_name'] : $was['job_name'])], 0];
    }
    if ($is['spouse'] > 0 && $is['spouse'] !== $was['spouse']) {
        $out['wed'] = ['wed', 'wed', ['them' => $is['spouse_name']], $is['spouse']];
    } elseif ($is['sweet'] > 0 && $is['sweet'] !== $was['sweet']) {
        $out['sweet'] = ['sweet', 'sweet', ['them' => $is['sweet_name']], $is['sweet']];
    }
    if ($is['rival'] > 0 && $is['rival'] !== $was['rival']) {
        $out['rival'] = ['fight', 'rival', ['them' => $is['rival_name']], $is['rival']];
    }
    if ($is['hospital'] > 0 && $was['hospital'] === 0) {
        $out['bed'] = ['bed', 'bed', [], 0];
    }
    if ($is['jail'] > 0 && $was['jail'] === 0) {
        $out['jail'] = ['jail', 'cell', [], 0];
    }
    if ($is['ambition'] !== $was['ambition']) {
        $out['want'] = ['want', 'want', ['dream' => god_dream($is['ambition'])], 0];
    }
    return $out;
}

/** Their life since they were chosen. $c: god_chosen(). */
function god_chosen_life(array $c, int $most = 40): array
{
    return god_life((int)$c['userid'], (int)$c['since'], $most);
}

/** For a chart: [at, all they have, level, clout], oldest first. */
function god_chosen_series(array $c): array
{
    global $db;
    $all = array_map(fn (array $l): array => [(int)$l['at'], (int)$l['money'], (int)$l['level'], (int)$l['clout']],
        $db->all('SELECT `at`, `money`, `level`, `clout` FROM `v4_god_looks` WHERE `chosen` = ? ORDER BY `at` LIMIT ' . MCC_CHOSEN_KEEP[0], [(int)$c['id']]));
    $n = count($all);
    if ($n <= MCC_CHOSEN_POINTS) {
        return $all;
    }
    return array_map(fn (int $i): array => $all[(int)round($i * ($n - 1) / (MCC_CHOSEN_POINTS - 1))], range(0, MCC_CHOSEN_POINTS - 1));
}

/** What the chosen one is doing now, and what comes next. $c: god_chosen(). */
function god_chosen_day(array $c): string
{
    return god_day((int)$c['userid']);
}

/** The same for any resident: where they are, what they are at, when they stir again, what they are after and whom they look out for. Plain text, or '' when they are not here. $pic: god_picture(), if it is to hand. */
function god_day(int $id, ?array $pic = null, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $p = $pic ?? god_picture($id);
    $t = $p ? $db->row('SELECT `r`.`due`, `t`.`arrives`, `c`.`cityname` FROM `v4_residents` AS `r` LEFT JOIN `v3_travel` AS `t` ON `t`.`userid` = `r`.`userid` AND `t`.`arrives` > ? LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `t`.`dest` WHERE `r`.`userid` = ? AND `r`.`state` = 1', [$now, $id]) : null;
    if ($t === null) {
        return '';
    }
    $name = $p['name'];
    $clock = fn (int $h): string => ($h % 24) . ':00';
    $where = $p['location'] === $p['home'] ? "at home in {$p['city_name']}" : "in {$p['city_name']}, away from home, which is {$p['home_name']}";
    $awake = resident_awake($p['starts'], $now);
    $next = (int)$t['due'] > $now ? 'in about ' . fair_left((int)$t['due'] - $now) : 'any minute now';
    $of = "{$id}/" . date('z', $now);
    $out = [match (true) {
        $p['hospital'] > 0 => god_line('chosen', 'day_bed', $of, ['name' => $name, 'left' => fair_left(60 * $p['hospital'])]),
        $p['jail'] > 0 => god_line('chosen', 'day_cell', $of, ['name' => $name, 'left' => fair_left(60 * $p['jail'])]),
        $t['arrives'] !== null => god_line('chosen', 'day_road', $of, ['name' => $name, 'city' => text_from_html((string)$t['cityname']), 'left' => fair_left((int)$t['arrives'] - $now)]),
        !$awake => god_line('chosen', 'day_sleep', $of, ['name' => $name, 'where' => $where, 'hour' => $clock($p['starts'])]),
        default => "{$name} is {$where}. " . resident_doing(['hospital' => 0, 'jail' => 0] + $p) . '.',
    }];
    if ($awake && $t['arrives'] === null && $p['hospital'] + $p['jail'] === 0) {
        $out[] = god_line('chosen', 'day_next', $of, ['next' => $next, 'hour' => $clock($p['starts'] + MCC_RESIDENT_AWAKE)]);
    }
    $want = resident_words()['ambitions'][$p['ambition']] ?? null;
    if ($want !== null) {
        $out[] = god_line('chosen', 'day_want', $of, ['dream' => god_dream($p['ambition']), 'n' => number_format($p['got']), 'm' => number_format($p['goal']), 'what' => $want[1]]);
    }
    if ($p['rival'] > 0) {
        $out[] = god_line('chosen', 'day_rival', $of, ['them' => $p['rival_name']]);
    }
    return implode(' ', $out);
}
