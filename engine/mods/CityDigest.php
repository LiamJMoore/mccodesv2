<?php
declare(strict_types=1);

/**
 * LMCodes: what the city did while a player was out, on loggedin.php, on back.php, and in full on wire.php?since=. Whoever is new first, then
 * players, from the Wire, then the city, then a few residents, from their story book. It only repeats what is written down: when that is nothing, it says so.
 */
const MCC_DIGEST_FROM = 3 * 3600;          // away for this long is out
const MCC_DIGEST_BACK = 14 * 86400;        // it looks no further back than this
const MCC_DIGEST_OFFER = 3600;             // the home page offers it for this long after they come back
const MCC_DIGEST_LINES = [4, 2];           // of players and of residents, where it is one thing among others...
const MCC_DIGEST_ALL = [12, 5];            // ...and on its own page
/** What a number of each kind of resident's story is called. A kind that is not here is not counted out loud. */
const MCC_DIGEST_KINDS = ['fight' => ['fight', 'fights'], 'feud' => ['turn in a feud', 'turns in feuds'], 'rose' => ['promotion', 'promotions'], 'want' => ['ambition reached', 'ambitions reached'],
    'gang' => ['piece of gang business', 'pieces of gang business'], 'gone' => ['retirement', 'retirements'], 'robbery' => ['robbery among residents', 'robberies among residents'], 'wed' => ['wedding', 'weddings'], 'parted' => ['parting', 'partings'], 'heir' => ['word about an heir', 'words about heirs'], 'fell' => ['president sent down', 'presidents sent down'], 'house' => ['piece of family business', 'pieces of family business'], 'faith' => ['piece of news from the chapels', 'pieces of news from the chapels'], 'hot' => ['resident wanted on every street', 'residents wanted on every street']];

/** A court is no gossip, as the paper and Earwig have it. */
const MCC_DIGEST_COURT = '/Somebody has been talking|^(?:was in court for|was found (?:not )?guilty|has split a jury|has made a bargain with|was tried without|(?:has )?skipped bail|has been charged on)/';

/** Runs as each page draws its skyline, while `laston` is still what it was before this page. No query. */
function digest_visit(array $ir): string
{
    $seen = (int)$ir['laston'];
    if ($seen > 0 && $seen < time() - MCC_DIGEST_FROM) {
        $_SESSION['away_from'] = [$seen, time()];
    }
    return '';
}

/** Since when they were out, if they have only just come back and have not read about it: [from, until], or null. */
function digest_missed(): ?array
{
    $a = $_SESSION['away_from'] ?? null;
    return is_array($a) && $a[1] > time() - MCC_DIGEST_OFFER ? $a : null;
}

/** "9 hours", and from a day on as kin_span(). */
function digest_span(int $seconds): string
{
    $h = max(1, intdiv($seconds, 3600));
    return $seconds >= 86400 ? kin_span($seconds) : "{$h} hour" . ($h === 1 ? '' : 's');
}

/** What players and the city did, best first and then in the order it happened: rows for wire_items(). Not their own lines, nor anybody who has asked to be left out. $new gets the players who have come to town since then, newest first: [number => name]. One query, and one more if anybody is to be left out. */
function digest_players(int $since, int $me, int $most, int $each, ?array &$new = null): array
{
    global $db;
    // whoever is not to be named comes with the lines, as rows numbered 0
    $rows = $db->all("(SELECT `w`.`id`, `w`.`kind`, `w`.`userid`, `w`.`text`, `w`.`at`, `u`.`username` FROM `v4_wire` AS `w` LEFT JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`at` > ? AND `w`.`userid` <> ? AND `w`.`kind` <> 'arrival'
        AND (`w`.`userid` = 0 OR `u`.`userid` IS NOT NULL) AND " . MCC_WIRE_NOT_RESIDENTS . staff_off_boards() . " ORDER BY `w`.`id` DESC LIMIT 200) UNION ALL (SELECT 0, '', `h`.`userid`, '', 0, `h`.`username` FROM (" . MCC_COURIER_HUSH . ") AS `h`)
        UNION ALL (SELECT 0, 'arrival', `w`.`userid`, '', `w`.`at`, `u`.`username` FROM `v4_wire` AS `w` INNER JOIN `users` AS `u` ON `u`.`userid` = `w`.`userid` WHERE `w`.`kind` = 'arrival' AND `w`.`at` > ? AND `w`.`userid` <> ? AND `u`.`user_level` = 1"
        . staff_off_boards() . ' ORDER BY `w`.`id` DESC LIMIT 100)', [$since, $me, $since, $me]);
    $hush = array_column(array_filter($rows, fn (array $w): bool => (int)$w['id'] === 0 && $w['kind'] === ''), 'username', 'userid');
    $new = array_diff_key(array_column(array_filter($rows, fn (array $w): bool => (int)$w['id'] === 0 && $w['kind'] === 'arrival'), 'username', 'userid'), $hush);
    $said = courier_hushed(courier_hush_had($hush));
    $deeds = array_column(DIRT_DEEDS, 6);
    $all = [];
    foreach ($rows as $w) {
        $text = (string)$w['text'];
        if ((int)$w['id'] === 0 || isset($hush[(int)$w['userid']]) || $said($text) || in_array($text, $deeds, true) || preg_match(MCC_DIGEST_COURT, $text)) {
            continue;
        }
        $all[] = $w + ['worth' => courier_tell($text)['w'] ?? ((int)$w['userid'] > 0 ? 30 : 20)];
    }
    usort($all, fn (array $a, array $b): int => [$b['worth'], (int)$b['id']] <=> [$a['worth'], (int)$a['id']]);
    return digest_best($all, $most, [['userid', $each]]);
}

/** The first $most of a list that is in order of worth, with no more than so many alike in each of $caps ([column, how many]); newest first. The city itself, 0, has half of it at most. */
function digest_best(array $all, int $most, array $caps): array
{
    $out = $seen = [];
    foreach ($all as $w) {
        foreach ($caps as [$by, $n]) {
            if (($seen[$by][$w[$by]] ?? 0) >= ((int)$w['userid'] === 0 ? intdiv($most, 2) : $n)) {
                continue 2;
            }
        }
        foreach ($caps as [$by]) {
            $seen[$by][$w[$by]] = ($seen[$by][$w[$by]] ?? 0) + 1;
        }
        $out[] = $w;
        if (count($out) === $most) {
            break;
        }
    }
    usort($out, fn (array $a, array $b): int => [(int)$b['at'], (int)$b['id']] <=> [(int)$a['at'], (int)$a['id']]);
    return $out;
}

/** "Dot and Finch the Younger have got off the train. Say hello", from [number => name], or ''. */
function digest_arrivals(array $new): string
{
    if (!$new) {
        return '';
    }
    $some = array_slice($new, 0, count($new) === 4 ? 2 : 3, true);
    $names = array_map(fn (int $id, string $name): string => "<a href='viewuser.php?u={$id}'>" . e($name) . '</a>', array_keys($some), $some);
    $more = count($new) - count($some);
    $more > 0 ? $names[] = number_format($more) . ' more' : null;
    $last = array_pop($names);
    return "<p class='arrivals'>" . ($names ? implode(', ', $names) . ' and ' : '') . $last . (count($new) === 1 ? ' has' : ' have') . " got off the train. <a href='" . (count($new) === 1 ? 'mailbox.php?with=' . array_key_first($new) : 'chat.php?room=all') . "'>Say hello</a></p>";
}

/** The residents' biggest stories, as rows for wire_items(), and how much of each there was, in words. First those of residents this player knows, or of their gang. Not one about a player who is not to be named. One query. */
function digest_residents(int $since, int $most, int $each, int $alike, int $me = 0): array
{
    global $db;
    $rows = $db->all('SELECT * FROM (SELECT (SELECT GROUP_CONCAT(`k`.`kind`, \':\', `k`.`n`) FROM (SELECT `kind`, COUNT(*) AS `n` FROM `v4_resident_news` WHERE `at` > ? GROUP BY `kind`) AS `k`) AS `counts`,
            (SELECT MAX(`id`) FROM `v4_resident_news`) AS `last`, (SELECT `at` FROM `v4_resident_news` WHERE `big` < 2 ORDER BY `at` LIMIT 1) AS `oldest`) AS `c`
        LEFT JOIN (SELECT `n`.`id`, `n`.`at`, `n`.`big`, `n`.`kind` AS `sort`, `n`.`a` AS `userid`, `n`.`text`, `u`.`username`, `n`.`b` AS `them`, `v`.`username` AS `them_name`,
                (EXISTS (SELECT 1 FROM `v4_resident_bonds` WHERE `resident` = `n`.`a` AND `userid` = ?) OR (`n`.`gang` > 0 AND `n`.`gang` = (SELECT `gang` FROM `users` WHERE `userid` = ?))) AS `known` FROM `v4_resident_news` AS `n` INNER JOIN `users` AS `u` ON `u`.`userid` = `n`.`a`
            LEFT JOIN `users` AS `v` ON `v`.`userid` = `n`.`b` AND `n`.`b` > 0 WHERE `n`.`at` > ? AND `n`.`big` >= 2
            AND NOT (COALESCE(`v`.`user_level`, 0) <> 0 AND (`v`.`fedjail` > 0 OR EXISTS (SELECT 1 FROM `v3_perks` AS `p` WHERE `p`.`userid` = `v`.`userid` AND `p`.`perk` = \'unnamed\')))
            ORDER BY `known` DESC, `n`.`big` DESC, `n`.`id` DESC LIMIT 200) AS `s` ON 1 = 1 ORDER BY `s`.`known` DESC, `s`.`big` DESC, `s`.`id` DESC', [$since, $me, $me, $since]);
    $all = array_map(fn (array $n): array => $n + ['kind' => resident_news_kind((string)$n['sort'])], array_filter($rows, fn (array $n): bool => $n['id'] !== null));
    // scuffles are cleared out of the book from the oldest on, so if the oldest there is happened since, there may have been more
    $over = (int)$rows[0]['last'] >= MCC_RESIDENT_NEWS_KEEP[0] && (int)$rows[0]['oldest'] > $since;
    return [digest_best($all, $most, [['userid', $each], ['sort', $alike]]), digest_count((string)$rows[0]['counts'], $over)];
}

/** "31 fights and 2 promotions", from "fight:31,rose:2". $over: there may have been more fights than that. */
function digest_count(string $counts, bool $over): string
{
    $n = [];
    foreach (array_filter(explode(',', $counts)) as $c) {
        [$kind, $many] = explode(':', $c);
        $n[$kind] = (int)$many;
    }
    $out = [];
    foreach (MCC_DIGEST_KINDS as $kind => [$one, $many]) {
        if (($n[$kind] ?? 0) > 0) {
            $out[] = ($kind === 'fight' && $over ? 'over ' : '') . number_format($n[$kind]) . ' ' . ($n[$kind] === 1 ? $one : $many);
        }
    }
    $last = array_pop($out);
    return $last === null ? '' : ($out ? implode(', ', $out) . ' and ' : '') . $last;
}

/** All of it under a heading of its own, short or in full: who is new, what players did, then the city, then a few of the residents. Two queries, or three. */
function city_digest(int $since, int $me, string $title, bool $all = false): string
{
    $since = max($since, time() - MCC_DIGEST_BACK);
    [$players, $residents] = $all ? MCC_DIGEST_ALL : MCC_DIGEST_LINES;
    $lines = digest_players($since, $me, $players, $all ? 3 : 1, $new);
    [$theirs, $n] = digest_residents($since, $residents, 1, $all ? 2 : 1, $me);
    $ours = array_filter($lines, fn (array $w): bool => (int)$w['userid'] > 0);
    $city = array_filter($lines, fn (array $w): bool => (int)$w['userid'] === 0);
    $list = fn (array $lines): string => $lines ? "<ol class='wire" . ($all ? ' long' : '') . "'>" . wire_items($lines, $all) . '</ol>' : '';
    $o = "<section class='digest'>" . ($title !== '' ? "<h4>{$title}</h4>" : '') . digest_arrivals($new);
    if (!$lines && !$theirs) {
        $o .= $new ? '' : "<p class='quiet'>Nobody did anything worth writing down." . ($n !== '' ? " The residents managed {$n}." : '') . '</p>';
    } else {
        $o .= $ours || $new ? '' : "<p class='quiet'>No other player made the news.</p>";
        $o .= $all ? $list($ours) . ($city ? '<h5>The city</h5>' . $list($city) : '') : $list([...$ours, ...$city]);
        $o .= $theirs ? '<h5>Among the residents</h5>' . $list($theirs) : '';
        $o .= $all ? ($n !== '' ? "<p class='quiet'>The residents came to {$n} in all.</p>" : '') : "<p><a href='wire.php?since={$since}'>All of it</a></p>";
    }
    return $o . '</section>';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'digest_visit');
