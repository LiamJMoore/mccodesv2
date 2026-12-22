<?php
declare(strict_types=1);

/**
 * LMCodes: the days going by for the people in Souls.php, whether or not anybody is looking.
 *
 * Once a day the first page anybody opens moves their lives on: the hurt get up, the ones who went away come home, what
 * they think of each other drifts, and as often as not something happens to somebody. They fall out, make it up, are
 * hurt, move, marry. The Wire hears of it, their friends among the players get a message, and now and then one of them
 * rings somebody they have not seen for a while. No cron is needed: the setting engine_souls_day says how far it has got.
 */
const MCC_SOULS_CATCH_UP = 4;                        // days worked through at most when nobody has been about
const MCC_SOULS_EVENT = 60;                          // percent chance of something happening in a day
const MCC_SOULS_EVENTS = ['quarrel' => 22, 'makeup' => 20, 'hurt' => 17, 'move' => 13, 'odd' => 28];
const MCC_SOULS_WED = [62, 20];                      // what the two of them have to think of each other, and the percent chance of it on any day after that
const MCC_SOULS_HURT_DAYS = [3, 6];
const MCC_SOULS_MOVE_DAYS = [9, 24];
const MCC_SOULS_RING = 40;                           // percent of days on which somebody rings a player who has friends. Never more than one
const MCC_SOULS_TELL_FRIENDS = 30;                   // warmth at which somebody tells a player their news themselves

/** Called on every page with the player's row, and does nothing on nearly all of them. Never has anything to say. */
function souls_scene_note(array $ir): string
{
    global $db, $set;
    $at = (string)($set['engine_souls_day'] ?? '');
    $today = date('Y-m-d');
    if ($at !== '' && $at < $today && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_souls_day' AND `conf_value` = ?", [$today, $at]) === 1) {
        $days = max(1, min(MCC_SOULS_CATCH_UP, (int)round((strtotime($today) - strtotime($at)) / 86400)));
        for ($i = 0; $i < $days; $i++) {
            souls_day();
        }
        souls_rings();
    }
    return '';
}

/** Something has happened, and the city hears about it. */
function souls_news(string $kind, string $a, string $b = '', int $city = 0): void
{
    global $db;
    $pa = souls_people()[$a];
    $text = str_replace(['{a}', '{b}', '{city}'], [$pa['name'], $b === '' ? '' : souls_people()[$b]['name'], $city > 0 ? city_name($city) : ''], souls_one(souls_lines()['news'][$kind]));
    $id = $db->insert('v4_souls_news', ['at' => time(), 'kind' => $kind, 'a' => $a, 'b' => $b, 'text' => substr($text, 0, 255)]);
    if ($id % 50 === 0) {
        $db->exec('DELETE FROM `v4_souls_news` WHERE `id` < ?', [$id - 300]);
    }
    if ($kind !== 'talk') {
        wire_post('event', 0, $text, $pa['city']);
    }
}

/** The latest, newest first. $who: only what was about these people. */
function souls_latest(int $limit = 8, array $who = []): array
{
    global $db;
    $in = implode(', ', array_fill(0, count($who), '?'));
    return $db->all('SELECT `at`, `kind`, `a`, `b`, `text` FROM `v4_souls_news`' . ($who ? " WHERE `a` IN ({$in}) OR `b` IN ({$in})" : '') . ' ORDER BY `id` DESC LIMIT ' . $limit, [...$who, ...$who]);
}

/** Tell the players who are close to somebody, in that person's own words. */
function souls_tidings(string $kind, string $who, array $more = []): void
{
    global $db;
    $lines = souls_lines()['tidings'][$kind] ?? null;
    $p = souls_people()[$who];
    if ($lines === null) {
        return;
    }
    $to = $db->all('SELECT `k`.`userid` FROM `v4_souls_known` AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid` WHERE `k`.`who` = ? AND `k`.`warm` >= ? AND `k`.`grudge` < ? AND `u`.`laston` > ? LIMIT 3000',
        [$who, MCC_SOULS_TELL_FRIENDS, MCC_SOULS_COLD, time() - 14 * 86400]);
    souls_post(array_map(fn (array $r): array => [(int)$r['userid'], $who, souls_text(souls_one($lines), $p, $more), time() + random_int(10, 240) * 60], $to));
}

/** Leave a lot of messages at once: [[player, who, text, when], ...]. */
function souls_post(array $msgs): void
{
    global $db;
    foreach (array_chunk($msgs, 200) as $some) {
        $db->exec('INSERT INTO `v4_phone_msgs` (`userid`, `who`, `text`, `at`) VALUES ' . implode(', ', array_fill(0, count($some), '(?, ?, ?, ?)')), array_merge(...$some));
        foreach ($some as [$userid]) {
            heat_forget($userid);
        }
    }
}

function souls_set(string $who, array $set): void
{
    global $db;
    $db->exec('UPDATE `v4_souls` SET ' . implode(', ', array_map(fn (string $c): string => "`{$c}` = ?", array_keys($set))) . ' WHERE `who` = ?', [...array_values($set), $who]);
    unset($GLOBALS['mcc_souls']);
}

/** One day. $force names the thing that happens, for tests and for staff. Returns what did, or ''. */
function souls_day(string $force = ''): string
{
    global $db;
    unset($GLOBALS['mcc_souls']);
    $now = time();
    $db->exec('INSERT IGNORE INTO `v4_souls` (`who`) VALUES ' . implode(', ', array_fill(0, count(souls_books()['people']), '(?)')), array_keys(souls_books()['people']));
    foreach (souls_people() as $who => $p) {
        if ($p['state'] !== '' && $p['until'] <= $now) {
            $kind = $p['state'] === 'hurt' ? 'mend' : 'home';
            souls_set($who, ['state' => '', 'until' => 0, 'city' => 0]);
            souls_news($kind, $who);
            souls_tidings($kind, $who);
        }
    }
    // a day's drift, and those who are made for each other drift one way
    $db->exec('UPDATE `v4_souls_ties` SET `val` = GREATEST(-100, LEAST(100, `val` + FLOOR(RAND() * 5) - 2))');
    $pairs = [];
    foreach (souls_books()['people'] as $who => $p) {
        $sweet = (string)($p['sweet'] ?? '');
        if ($sweet !== '' && isset(souls_books()['people'][$sweet])) {
            $pairs[implode('|', $who < $sweet ? [$who, $sweet] : [$sweet, $who])] = 1;
        }
    }
    $people = souls_people();
    $wed = [];
    foreach (array_map(fn (string $k): array => explode('|', $k), array_keys($pairs)) as [$a, $b]) {
        if ($people[$a]['ex'] !== $b && $people[$a]['spouse'] === '' && $people[$b]['spouse'] === '') {
            $db->exec('UPDATE `v4_souls_ties` SET `val` = LEAST(100, `val` + ?) WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)', [random_int(0, 1), $a, $b, $b, $a]);
            $have = $db->all('SELECT `val` FROM `v4_souls_ties` WHERE (`a` = ? AND `b` = ?) OR (`a` = ? AND `b` = ?)', [$a, $b, $b, $a]);
            if ($people[$a]['state'] === '' && $people[$b]['state'] === '' && count($have) === 2 && min(array_column($have, 'val')) >= MCC_SOULS_WED[0] && ($force === 'wed' || random_int(1, 100) <= MCC_SOULS_WED[1])) {
                $wed[] = [$a, $b];
            }
        }
    }
    if ($wed && ($force === '' || $force === 'wed')) {                       // one wedding a day is plenty
        [$a, $b] = souls_one($wed);
        souls_set($a, ['spouse' => $b, 'ex' => '', 'since' => $now]);
        souls_set($b, ['spouse' => $a, 'ex' => '', 'since' => $now]);
        souls_news('wed', $a, $b);
        souls_tidings('wed', $a, ['b' => $people[$b]['short']]);
        return 'wed';
    }
    if ($force === '' && random_int(1, 100) > MCC_SOULS_EVENT) {
        return '';
    }
    $kind = $force;
    if ($kind === '') {
        $at = random_int(1, array_sum(MCC_SOULS_EVENTS));
        foreach (MCC_SOULS_EVENTS as $kind => $n) {
            if (($at -= $n) <= 0) {
                break;
            }
        }
    }
    $well = array_keys(array_filter($people, fn (array $p): bool => $p['state'] === ''));
    if ($kind === 'quarrel' || $kind === 'makeup') {
        $low = $kind === 'quarrel' ? '`t`.`val` + RAND() * 70' : 'ABS(`t`.`val` + 25) + RAND() * 40';       // the ones who are near it already, mostly
        $r = $db->row("SELECT `t`.`a`, `t`.`b`, `t`.`val` FROM `v4_souls_ties` AS `t` INNER JOIN `v4_souls_ties` AS `o` ON `o`.`a` = `t`.`b` AND `o`.`b` = `t`.`a` WHERE `t`.`val` " . ($kind === 'quarrel' ? '> -60' : '< 25') . " ORDER BY {$low} LIMIT 1");
        if ($r === null) {
            return '';
        }
        souls_tie($r['a'], $r['b'], $kind === 'quarrel' ? -30 : 30);
        if ($kind === 'quarrel' && $people[$r['a']]['spouse'] === $r['b'] && (int)$r['val'] < 25) {
            foreach ([[$r['a'], $r['b']], [$r['b'], $r['a']]] as [$x, $y]) {
                souls_set($x, ['spouse' => '', 'ex' => $y, 'since' => $now]);
            }
            souls_news('split', $r['a'], $r['b']);
            souls_tidings('split', $r['a'], ['b' => $people[$r['b']]['short']]);
            return 'split';
        }
        souls_news($kind, $r['a'], $r['b']);
        return $kind;
    }
    if (!$well) {
        return '';
    }
    $a = souls_one($well);
    if ($kind === 'hurt') {
        souls_set($a, ['state' => 'hurt', 'until' => $now + random_int(...MCC_SOULS_HURT_DAYS) * 86400]);
        souls_news('hurt', $a);
        souls_tidings('hurt', $a);
    } elseif ($kind === 'move') {
        $to = array_values(array_diff(souls_cities(), [$people[$a]['city']]));
        if (!$to) {
            return '';
        }
        $friends = array_values(array_filter(array_map(fn (string $o): int => $people[$o]['city'] ?? 0, array_keys(array_filter($people[$a]['ties'], fn (int $v): bool => $v > 10))), fn (int $c): bool => in_array($c, $to, true)));
        $city = $friends && random_int(1, 100) <= 60 ? souls_one($friends) : souls_one($to);                // to somebody they know, more often than not
        souls_news('move', $a, '', $city);
        souls_tidings('move', $a, ['city' => city_name($city)]);
        souls_set($a, ['state' => 'away', 'city' => $city, 'until' => $now + random_int(...MCC_SOULS_MOVE_DAYS) * 86400]);
    } else {
        souls_news('odd', $a);
    }
    return $kind;
}

/** Now and then one of them rings a player who has been playing lately. What about goes by how the player is. */
function souls_rings(): void
{
    global $db;
    $now = time();
    $rows = $db->all('SELECT `k`.`userid`, `k`.`who`, `k`.`warm`, `k`.`trust`, `k`.`seen`, `u`.`jail`, `u`.`hospital`, `h`.`points` FROM `v4_souls_known` AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid` LEFT JOIN `v4_heat` AS `h` ON `h`.`userid` = `k`.`userid`
                      WHERE `u`.`laston` > ? AND `k`.`warm` >= 15 AND `k`.`grudge` < ? ORDER BY `k`.`userid` LIMIT 6000', [$now - 3 * 86400, MCC_SOULS_COLD]);
    $by = [];
    foreach ($rows as $r) {
        $by[$r['userid']][] = $r;
    }
    $w = souls_lines();
    $out = [];
    foreach ($by as $userid => $friends) {
        if (random_int(1, 100) > MCC_SOULS_RING) {
            continue;
        }
        $k = souls_one($friends);
        $p = souls_people()[$k['who']] ?? null;
        if ($p === null || $p['state'] === 'hurt') {
            continue;
        }
        $text = (int)$k['jail'] > 0 ? $w['ring_after']['jail'] : ((int)$k['hospital'] > 0 ? $w['ring_after']['hospital'] : ((int)$k['points'] > 6000 ? $w['ring_after']['heat'] : null));
        $text ??= souls_one(random_int(1, 100) <= 35 ? $w['ring_ask'] : ((int)$k['warm'] >= MCC_SOULS_FRIEND[0] && (int)$k['trust'] >= MCC_SOULS_FRIEND[1] && random_int(1, 100) <= 25 ? $w['ring_door'] : $w['ring']));
        $b = souls_person((string)array_rand($p['ties']));
        $out[] = [(int)$userid, $k['who'], souls_text($text, $p, ['b' => $b['short'] ?? 'somebody']), $now + random_int(20, 540) * 60];
    }
    souls_post($out);
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'souls_scene_note');             // first, and it never says anything, so nothing can stop it running
