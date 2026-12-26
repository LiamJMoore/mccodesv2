<?php
declare(strict_types=1);
/**
 * What is on in every city today (LMCodes): the lines under each stop on Departures, and the list over the city map.
 *
 * Everything here is known to anybody who opens the page it links to: who is fighting whom and when, where the races are, where the
 * wanted man is hiding, what has come in on the lorries. Nothing is made up: a city where nothing is on has no line. The news that is
 * the same for everybody is gathered once and kept for two minutes in one row (v4_city_today). Two things are a player's own and are
 * asked for them alone: friends who are in town, and somebody in the streets who has more to say to them (engine/mods/Streets.php).
 *
 * A FRIEND IS NAMED only when each has the other on their list, neither has blocked the other, and any page may say where they are:
 * seek_unseen_sql() and seek_away_sql() in engine/mods/Seek.php decide that, as they do for the search and for a profile. Whoever has
 * said that friends are not to be told when they are about (engine/mods/Friends.php) is not named either.
 *
 * A line is ['c' => city, 't' => ready to print, 'h' => page, 'w' => how much it matters, 'from', 'until', 'lv' => level it means anything to].
 * It is shown between 'from' and 'until' whatever happens to the row it is kept in, so an old row never says that something is on when it is over.
 */

const MCC_TODAY_KEPT = 120;                // seconds the news of the city is kept before somebody gathers it again
const MCC_TODAY_LINES = 2;                 // for each city on Departures
const MCC_TODAY_HERE = 5;                  // and over the map of the city you are in
const MCC_TODAY_SOON = 6 * 3600;           // something that begins within this long is worth a line
const MCC_TODAY_DEAR = 3;                  // cities where something fetches the best price anywhere that get a line for it
const MCC_TODAY_ABOUT = 2 * 86400;         // a friend who has not been seen for longer than this is not somebody to travel for

/** Text from a player or a list, as plain ASCII that can go on a page as it is and into JSON. */
function today_text(string $plain): string
{
    return (string)preg_replace('/[\x80-\xFF]/', '', htmlentities($plain, ENT_QUOTES, 'cp1252'));       // nothing left that JSON will not take
}

/** "20:00", or "20:00 tomorrow". */
function today_clock(int $at, int $now): string
{
    return date('H:i', $at) . (date('Y-m-d', $at) === date('Y-m-d', $now) ? '' : ' tomorrow');
}

/** The news of every city, the same for everybody. */
function today_gather(int $now): array
{
    global $db;
    $out = [];
    $add = function (int $city, int $weight, string $text, string $page, int $from, int $until, int $level = 1) use (&$out, $now): void {
        if ($until > $now) {
            $out[] = ['c' => $city, 'w' => $weight, 't' => $text, 'h' => $page, 'from' => $from, 'until' => $until, 'lv' => $level];
        }
    };
    // who is fighting for a precinct, who is wanted, and who holds the city: one query
    $rows = $db->all("SELECT 'siege' AS `kind`, `city`, `precinct` AS `n`, `starts` AS `at`, `a_name` AS `a`, `b_name` AS `b`, `state` AS `s` FROM `v4_sieges` WHERE `state` IN ('called', 'on')
        UNION ALL (SELECT 'wanted', `city`, `id`, `ends`, `villain`, '', `status` FROM `v4_wanted` ORDER BY `id` DESC LIMIT 1)
        UNION ALL (SELECT 'held', `t`.`city`, `t`.`points`, `t`.`gang`, `g`.`gangNAME`, '', '' FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` WHERE `t`.`week` = ? AND `t`.`points` >= ?)", [turf_week($now), MCC_TURF_MIN_POINTS]);
    $held = [];
    foreach ($rows as $r) {
        $city = (int)$r['city'];
        $at = (int)$r['at'];
        if ($r['kind'] === 'siege') {
            $who = today_text(gang_plain($r['a'])) . ' against ' . today_text($r['b'] === '' ? 'the mob' : gang_plain($r['b']));
            $page = "siege.php?ground={$r['n']}";
            if ($r['s'] === 'on') {
                $add($city, 100, "A siege: {$who}", $page, $now, $now + 1800);
            } elseif ($at - $now < 86400) {
                $add($city, 80, "A siege at " . today_clock($at, $now) . ": {$who}", $page, $now, $at);
            }
        } elseif ($r['kind'] === 'wanted') {
            if ($r['s'] === 'open' && isset(MCC_WANTED[$r['a']])) {
                $add($city, 90, today_text(wanted_name(['villain' => $r['a']])) . ', wanted, is hiding here', 'wanted.php', $now, $at);
            }
        } elseif (!isset($held[$city]) || [-(int)$r['n'], $at] < $held[$city][0]) {
            $held[$city] = [[-(int)$r['n'], $at], gang_plain($r['a'])];        // the most influence, and in a tie the older gang, as in turf_standings()
        }
    }
    foreach ($held as $city => [, $gang]) {
        $add($city, 10, today_text($gang) . ' hold it this week', 'turf.php', $now, $now + 1800);
    }
    // boxing: the big nights first
    foreach (corner_ahead(1, $now) as $c) {
        $weight = ['big' => 78, 'hall' => 58, 'club' => 28][$c['tier']];
        $word = $c['tier'] === 'big' ? 'A big night of boxing' : 'Boxing';
        if ($c['opens'] - $now < MCC_TODAY_SOON) {
            $add($c['city'], $weight, "{$word} at " . today_text($c['hall']) . ', ' . today_clock($c['opens'], $now), 'corner.php?do=nights', $now, $c['opens']);
        }
        $add($c['city'], $weight, "{$word} at " . today_text($c['hall']) . ' tonight', 'corner.php?do=nights', $c['opens'], min($c['closes'], $c['opens'] + 6 * 3600));
    }
    // the races: the meeting that is on, and the next
    for ($slot = track_slot_at($now), $i = 0; $i < 2; $i++, $slot++) {
        $at = track_slot_starts($slot);
        $last = $at + (MCC_TRACK_RACES - 1) * MCC_TRACK_GAP;
        $city = track_slot_city($slot);
        $add($city, 45, 'Racing from ' . today_clock($at, $now) . ', and the book is open', 'track.php', $at - MCC_TRACK_OPEN, $at);
        $add($city, 60, 'Racing now, the last at ' . date('H:i', $last), 'track.php', $at, $last);
    }
    // a work that has just opened
    foreach (works_standing() as $city => $sites) {
        foreach ($sites as $site) {
            if ((int)$site[1] === 4 && isset(MCC_WORKS[$site[0]]) && ($opened = (int)($site[3] ?? 0)) > $now - 86400 && $opened <= $now) {
                $add((int)$city, 50, 'The new ' . strtolower(MCC_WORKS[$site[0]]['name']) . ' has opened', "works.php?city={$city}", $now, $opened + 86400);
            }
        }
    }
    // the lots that come in for an hour, and where something fetches more than anywhere else
    $in = [];
    foreach (trade_schedule(0, $now, 1) as $l) {                               // the open ones come first
        $what = today_text(MCC_TRADE_GOODS[$l['good']][0]);
        $level = MCC_TRADE_GOODS[$l['good']][3];
        if ($l['open']) {
            if ($l['left'] > 0) {
                $in[$l['city'] . $l['good']] = true;
                $add($l['city'], 55, "{$what} at the trading post until " . today_clock($l['ends'], $now), 'trade.php?v=lots', $now, $l['ends'], $level);
            }
        } elseif (!isset($in[$l['city'] . $l['good']])) {                      // more of what is on the shelves already is no news
            $add($l['city'], 38, "{$what} due in at " . today_clock($l['at'], $now), 'trade.php?v=lots', $now, $l['at'], $level);
        }
    }
    $best = [];
    foreach (trade_homes() as $good => $home) {
        [$name, $price, , $level, $kind] = MCC_TRADE_GOODS[$good];
        if ($kind !== 'staple') {
            continue;                              // what is contraband nobody advertises
        }
        $top = [0, 0];
        foreach (array_keys(city_names()) as $city) {
            $top = max($top, [trade_sell_price($good, $home, (int)$city, $now, 0.0, econ_crate($good, (int)$city)), (int)$city]);
        }
        $best[] = [$top[0] / $price, $top[1], $name, $level];
    }
    rsort($best);
    $dear = [];
    foreach ($best as [, $city, $name, $level]) {
        if (count($dear) < MCC_TODAY_DEAR && !isset($dear[$city])) {
            $dear[$city] = true;
            $add($city, 30, 'The best price anywhere for ' . today_text(lcfirst($name)), 'trade.php', $now, $now + 1800, $level);
        }
    }
    return $out;
}

/** The same, kept: gathered again by one visitor every two minutes, while everybody else reads what there is. */
function today_news(?int $now = null): array
{
    global $db;
    $now ??= time();
    return once("today_news_{$now}", function () use ($db, $now): array {
        $kept = $db->row('SELECT `at`, `news` FROM `v4_city_today` WHERE `id` = 1');
        if ($kept !== null && (int)$kept['at'] > $now - MCC_TODAY_KEPT && (int)$kept['at'] <= $now) {
            return json_decode($kept['news'], true) ?: [];
        }
        $asked = $db->num_queries;
        $news = json_decode((string)($kept['news'] ?? ''), true) ?: [];
        if ($kept === null || $db->exec('UPDATE `v4_city_today` SET `at` = ? WHERE `id` = 1 AND `at` = ?', [$now, $kept['at']]) === 1) {
            $fresh = backstage(fn (): array => today_gather($now));            // if one of them is in trouble, the pages carry on with the last list
            if ($fresh !== null) {
                $news = $fresh;
                $db->run('INSERT INTO `v4_city_today` (`id`, `at`, `news`) VALUES (1, ?, ?) ON DUPLICATE KEY UPDATE `news` = VALUES(`news`)', [$now, json_encode($news)]);
            }
        }
        $GLOBALS['MCC_CLOCK_QUERIES'] = (int)($GLOBALS['MCC_CLOCK_QUERIES'] ?? 0) + $db->num_queries - $asked;      // the city's work, not the page's (header.php)
        return $news;
    });
}

/** What is a player's own: friends who may be named, and who has something more to say to them. One query each. */
function today_mine(int $userid, int $now): array
{
    global $db;
    $out = [];
    $by = [];
    $quiet = function_exists('friend_prefs') ? ' AND NOT EXISTS (SELECT 1 FROM `v4_friend_prefs` AS `q` WHERE `q`.`userid` = `u`.`userid` AND `q`.`about` = 0)' : '';
    foreach ($db->all('SELECT `u`.`userid`, `u`.`username`, `u`.`location` FROM `friendslist` AS `f` INNER JOIN `friendslist` AS `m` ON `m`.`fl_ADDER` = `f`.`fl_ADDED` AND `m`.`fl_ADDED` = `f`.`fl_ADDER`
                       INNER JOIN `users` AS `u` ON `u`.`userid` = `f`.`fl_ADDED`
                       WHERE `f`.`fl_ADDER` = ? AND `u`.`userid` <> `f`.`fl_ADDER` AND `u`.`laston` > ? AND `u`.`user_level` <> 0 AND NOT ' . seek_unseen_sql('u', $now) . ' AND NOT ' . seek_away_sql('u', $now) . $quiet . '
                       AND NOT EXISTS (SELECT 1 FROM `blacklist` AS `b` WHERE (`b`.`bl_ADDER` = `u`.`userid` AND `b`.`bl_ADDED` = `f`.`fl_ADDER`) OR (`b`.`bl_ADDER` = `f`.`fl_ADDER` AND `b`.`bl_ADDED` = `u`.`userid`))
                       GROUP BY `u`.`userid`, `u`.`username`, `u`.`location`, `u`.`laston` ORDER BY `u`.`laston` DESC, `u`.`userid` LIMIT 60', [$userid, $now - MCC_TODAY_ABOUT]) as $u) {
        $by[(int)$u['location']][] = $u;
    }
    foreach ($by as $city => $who) {
        $more = count($who) - 1;
        $name = today_text(html_entity_decode((string)$who[0]['username'], ENT_QUOTES, 'ISO-8859-1'));
        $out[] = ['c' => $city, 'w' => 75, 't' => $name . ($more === 0 ? ' is in town' : ($more === 1 ? ' and another friend are in town' : " and {$more} more friends are in town")),
            'h' => $more === 0 ? "viewuser.php?u={$who[0]['userid']}" : 'friendslist.php', 'from' => 0, 'until' => $now + 60, 'lv' => 1];
    }
    $memory = json_decode((string)$db->value('SELECT `memory` FROM `v4_streets` WHERE `userid` = ?', [$userid], ''), true) ?: [];
    foreach (streets_waiting($memory) as $city => $faces) {
        $out[] = ['c' => $city, 'w' => 65, 't' => today_text(streets_town($city)['faces'][$faces[0]]['name']) . ' has more to say to you', 'h' => 'streets.php', 'from' => 0, 'until' => $now + 60, 'lv' => 1];
    }
    return [...$out, ...among_today($userid, $now)];                    // and who would like a word (engine/mods/Among.php)
}

/** What to say about each city to one player: [city => [line, ...]], the most important first. Cities with nothing on are not in it. */
function today_lines(int $userid, int $level, int $most = MCC_TODAY_LINES, ?int $now = null): array
{
    $now ??= time();
    $all = array_filter([...today_news($now), ...today_mine($userid, $now)], fn (array $l): bool => $l['from'] <= $now && $l['until'] > $now && $l['lv'] <= $level && city_shut_page((string)strtok($l['h'], '?')) === '');
    usort($all, fn (array $a, array $b): int => [$b['w'], $a['until'], $a['t']] <=> [$a['w'], $b['until'], $b['t']]);
    $out = [];
    foreach ($all as $l) {
        if (count($out[$l['c']] ?? []) < $most) {
            $out[$l['c']][] = $l;
        }
    }
    return $out;
}

/** The list over the map of the city the player is in, or '' when nothing is on. Who holds it is said above it. */
function today_here(int $userid, int $level, int $city): string
{
    $lines = array_filter(today_lines($userid, $level, MCC_TODAY_HERE + 1)[$city] ?? [], fn (array $l): bool => $l['h'] !== 'turf.php');
    if (!$lines) {
        return '';
    }
    return "<section class='today' aria-labelledby='today'><h4 id='today'>On today</h4><ul>" . implode('', array_map(fn (array $l): string => "<li><a href='" . e($l['h']) . "'>{$l['t']}</a></li>", array_slice($lines, 0, MCC_TODAY_HERE))) . '</ul></section>';
}
