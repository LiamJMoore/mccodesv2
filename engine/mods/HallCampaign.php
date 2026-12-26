<?php
declare(strict_types=1);

/**
 * LMCodes: a campaign for City Hall. Somebody to beat, and people to win over. Part of CityHall.php, which has the office itself.
 *
 * THE CITY'S OWN PEOPLE. Two of a city's known characters (engine/hall/folk.php; they are the ones on souls.php) are ready to stand each
 * week, each on one of their two policies. With no player's poster up, both stand. When a player stands, one steps back and their
 * crowds go over to the other. The last steps back too, once three players are standing and MCC_HALL_FOLK_BOW people have voted. A character
 * somebody has voted for never steps back. They pay no deposit, and in office they run their policy, take no cut and sign for one public work.
 * Where two residents are standing, neither of the two does unless a player has voted for them.
 *
 * RESIDENTS stand by the players' rules and pay the players' deposit (ResidentHall.php). They go round the crowds as players do and gain by the same
 * table. Those who only vote are one bloc: all the residents of a city together count MCC_HALL_BLOC, which is one player's vote, shared out as they
 * voted. So they can break a tie between two players and never overturn what players have voted: a tie at the count goes to whoever has more players behind them,
 * and then to a player. Until a player stands or votes in a city, it is the residents' own business there and they count MCC_HALL_BLOC_ALONE.
 *
 * THE CROWDS. A city has four. Each leans to whoever has done most for it since Monday, in that city, by things players do anyway: the
 * deeds in folk.php, up to MCC_HALL_FAVOUR_DAY a day with each crowd. Characters go round their crowds every day and gain a little with each.
 *
 * THE COUNT. A player's vote counts MCC_HALL_VOTE. A crowd counts less than that, less again as more people vote, and nothing from ten
 * voters on (MCC_HALL_CROWD), so a busy city is decided by its players. A crowd nobody has done anything for stays at home. Whoever
 * takes the office needs two behind them, people or crowds: nobody gets in on one vote. Alone against a character it takes your own
 * vote and two crowds, which is three or four days of ordinary play in the right places.
 *
 * All of it follows from the votes, the posters, the favours and the calendar, so there is nothing to run and no half-finished state:
 * the page and the count on Monday ask the same function, hall_count(). How residents would vote is kept as totals, worked out city by city through the week. Elections before the setting engine_hall_new have none of this.
 *
 * Money: none. A character's public work is paid from the city fund, as a Don's is.
 */
const MCC_HALL_VOTE = 3;                                   // what one player's vote counts
const MCC_HALL_CROWD = [[5, 2], [10, 1]];                  // with fewer than 5 voters a crowd counts 2, with fewer than 10 it counts 1, then nothing
const MCC_HALL_FAVOUR_DAY = 8;                             // the most one player can do for one crowd in a day
const MCC_HALL_FOLK_DAY = [5, 3, 1];                       // what a character gains each day: with their own crowd, the next one, the others; one more or less by the day
const MCC_HALL_FOLK_BOW = 5;                               // voters it takes before the last character steps back, with three players standing
const MCC_HALL_BLOC = 3;                                   // what all the residents of a city count between them: never more than MCC_HALL_VOTE...
const MCC_HALL_BLOC_ALONE = 12;                            // ...except where no player stands and none has voted
const MCC_HALL_BACKERS = 2;                                // people and crowds it takes to win at all

function hall_words(): array
{
    static $w = null;
    return $w ??= require dirname(__DIR__) . '/hall/folk.php';
}

/** One of the city's own people who may stand, or null. */
function hall_folk(string $who): ?array
{
    $p = hall_words()['folk'][$who] ?? null;
    return $p === null ? null : $p + ['id' => $who, 'short' => explode(' ', str_replace(['Lady ', 'Professor ', 'Lieutenant ', 'Sister ', 'Auntie '], '', $p['name']))[0]];
}

/** Whether the election for this week is run by these rules. */
function hall_is_new(string $week): bool
{
    global $set;
    $from = (string)($set['engine_hall_new'] ?? '');
    return $from !== '' && strcmp($week, $from) >= 0;
}

/** Whether residents stand and vote in the election for this week. */
function hall_has_residents(string $week): bool
{
    global $set;
    $from = (string)($set['engine_hall_residents'] ?? '');
    return $from !== '' && strcmp($week, $from) >= 0 && hall_is_new($week);
}

/** The crowds of a city: [key => name]. None in a city the owner has added. */
function hall_crowds(int $city): array
{
    return hall_words()['cities'][$city] ?? [];
}

/** The two who are ready to stand in a city in a week, the likelier to stay first: [id => policy]. The same all week, on every page. */
function hall_ticket(int $city, string $week): array
{
    $all = array_keys(array_filter(hall_words()['folk'], fn (array $p): bool => $p['city'] === $city));
    $r = art_random(crc32("hall/{$week}/{$city}") & 0x3fffffff);
    for ($i = count($all) - 1; $i > 0; $i--) {
        $j = $r(0, $i);
        [$all[$i], $all[$j]] = [$all[$j], $all[$i]];
    }
    $out = [];
    foreach (array_slice($all, 0, 2) as $who) {
        $can = array_keys(hall_folk($who)['says']);
        $pick = $can[$r(0, count($can) - 1)];
        $out[$who] = in_array($pick, $out, true) ? (array_values(array_diff($can, [$pick]))[0] ?? $pick) : $pick;
    }
    return $out;
}

/** How far a character has got with a crowd, $days (0 to 7) into the week before the election. */
function hall_folk_favour(string $who, string $crowd, string $week, float $days): int
{
    $at = array_search($crowd, hall_folk($who)['crowds'], true);
    $usual = MCC_HALL_FOLK_DAY[$at === false ? 2 : $at];
    $r = art_random(crc32("round/{$week}/{$who}/{$crowd}") & 0x3fffffff);
    $sum = 0.0;
    for ($d = 0; $d < 7; $d++) {
        $sum += max(0, $usual + $r(-1, 1)) * max(0, min(1, $days - $d));
    }
    return (int)floor($sum + .0001);
}

/** What a crowd counts for when this many people have voted. */
function hall_crowd_size(int $voters): int
{
    foreach (MCC_HALL_CROWD as [$below, $size]) {
        if ($voters < $below) {
            return $size;
        }
    }
    return 0;
}

/** $points shared out by $votes, [key => votes]: whole points, and what is left over goes to whoever is owed most of one. */
function hall_share(int $points, array $votes): array
{
    $sum = array_sum($votes);
    if ($sum <= 0) {
        return [];
    }
    $out = $rest = [];
    foreach ($votes as $key => $n) {
        $out[$key] = intdiv($points * $n, $sum);
        $rest[$key] = $points * $n % $sum;
    }
    arsort($rest);
    foreach (array_slice(array_keys($rest), 0, $points - array_sum($out)) as $key) {
        $out[$key]++;
    }
    return $out;
}

/**
 * One city's election as it stands. $posters: the players' and the residents', oldest first, each with 'userid', 'username', 'pledge', 'policy', 'votes' (players' votes). $folk: players' votes
 * for characters, [id => n]. $favour: [crowd => [userid => points]]. $days: how much of the week has gone, 7 at the count. $poll: the residents' votes, [key => n]. No query.
 * Returns ['posters' => everybody's, the leader first, each with 'key' (u12 or a character's id), 'soul', 'resident', 'ai' (one of the Twelve), 'score', 'crowds', 'polled' (the residents who voted for them), 'points' (what those count) and
 * 'backers' added; 'bloc' => what the residents count, 'polls' => how many of them voted for somebody; 'crowds' => [key => ['name', 'size', 'to' => whom, 'points' => [poster key => points]]]; 'voters', 'total', 'won' => the poster who
 * would take the office, or null; 'back' => the characters who have stepped back].
 */
function hall_count(int $city, string $week, array $posters, array $folk, array $favour, float $days, array $poll = []): array
{
    $all = $theirs = [];
    foreach ($posters as $p) {
        $resident = resident_named($p['username']);
        $row = ['key' => 'u' . $p['userid'], 'soul' => '', 'resident' => $resident, 'ai' => cast_named($p['username']), 'votes' => (int)$p['votes'], 'score' => 0, 'crowds' => [], 'polled' => 0, 'points' => 0] + $p;
        $resident ? $theirs[$row['key']] = $row : $all[$row['key']] = $row;
    }
    $ours = count(array_filter($all, fn (array $p): bool => !$p['ai']));       // the Twelve are on nobody's side in this: where only they stand, no player does (CastHall.php)
    uasort($all, fn (array $a, array $b): int => $a['ai'] <=> $b['ai']);
    $all += $theirs;                                                           // players first, whoever was earlier: a tie is theirs
    $voters = array_sum(array_column($all, 'votes')) + array_sum($folk);
    $ticket = hall_ticket($city, $week);
    $many = count($posters) === 0 ? 2 : (count($theirs) >= 2 || (count($posters) >= 3 && $voters >= MCC_HALL_FOLK_BOW) ? 0 : 1);
    $stay = array_filter($ticket, fn (string $who): bool => ($folk[$who] ?? 0) > 0, ARRAY_FILTER_USE_KEY);
    foreach ($ticket as $who => $policy) {
        if (count($stay) < $many) {
            $stay[$who] = $policy;
        }
    }
    $back = array_keys(array_diff_key($ticket, $stay));
    foreach (array_intersect_key($ticket, $stay) as $who => $policy) {
        $p = hall_folk($who);
        $all[$who] = ['key' => $who, 'soul' => $who, 'resident' => false, 'ai' => false, 'userid' => 0, 'username' => $p['name'], 'pledge' => $p['says'][$policy], 'policy' => $policy, 'at' => 0, 'votes' => (int)($folk[$who] ?? 0), 'score' => 0, 'crowds' => [], 'polled' => 0, 'points' => 0];
    }
    $size = hall_crowd_size($voters);
    $crowds = [];
    foreach (hall_crowds($city) as $crowd => $name) {
        $points = [];
        foreach ($all as $key => $p) {
            if ($p['soul'] === '') {
                $n = (int)($favour[$crowd][$p['userid']] ?? 0);
            } else {
                $n = hall_folk_favour($p['soul'], $crowd, $week, $days);
                foreach (count($stay) === 1 ? $back : [] as $who) {             // whoever stepped back has sent their people over
                    $n = max($n, hall_folk_favour($who, $crowd, $week, $days));
                }
            }
            if ($n > 0) {
                $points[$key] = $n;
            }
        }
        arsort($points);                                                       // a tie keeps the order: players before characters, the older poster first
        $to = (string)(array_key_first($points) ?? '');
        $crowds[$crowd] = ['name' => $name, 'size' => $size, 'to' => $to, 'points' => $points];
        if ($to !== '' && $size > 0) {
            $all[$to]['crowds'][] = $crowd;
        }
    }
    $poll = array_filter(array_replace(array_fill_keys(array_keys($all), 0), array_intersect_key($poll, $all)));      // a vote for somebody who is not standing any more is for nobody
    $bloc = $ours === 0 && $voters === 0 ? MCC_HALL_BLOC_ALONE : MCC_HALL_BLOC;
    $points = hall_share($bloc, $poll);
    foreach ($all as $key => &$p) {
        $p['polled'] = $poll[$key] ?? 0;
        $p['points'] = $points[$key] ?? 0;
        $p['score'] = $p['votes'] * MCC_HALL_VOTE + count($p['crowds']) * $size + $p['points'];
        $p['backers'] = $p['votes'] + count($p['crowds']) + ($bloc !== MCC_HALL_BLOC ? $p['points'] : ($p['resident'] || $p['ai'] || $p['soul'] !== '' ? min(1, $p['points']) : 0));        // the residents may settle a tie between players, but they are not the second a player needs
    }
    unset($p);
    uasort($all, fn (array $a, array $b): int => [$b['score'], $b['votes'], $a['resident'], $b['polled']] <=> [$a['score'], $a['votes'], $b['resident'], $a['polled']]);        // and here
    $won = null;                                                               // the first with enough behind them: somebody on their own vote alone does not keep the next one out
    foreach ($all as $p) {
        if ($p['backers'] >= MCC_HALL_BACKERS) {
            $won = $p;
            break;
        }
    }
    return ['posters' => $all, 'crowds' => $crowds, 'voters' => $voters, 'total' => array_sum(array_column($all, 'score')), 'bloc' => $poll ? $bloc : 0, 'polls' => array_sum($poll), 'back' => $back,
        'won' => $won];
}

/** The votes characters have had in an election: [city => [id => n]]. */
function hall_folk_votes(string $week, int $city = 0): array
{
    global $db;
    $names = array_column(array_map(fn (string $k, array $p): array => [$k, $p['n']], array_keys(hall_words()['folk']), hall_words()['folk']), 0, 1);
    $out = [];
    foreach ($db->all('SELECT `city`, `candidate`, COUNT(*) AS `n` FROM `v4_hall_votes` WHERE `week` = ? AND `candidate` < 0' . ($city > 0 ? ' AND `city` = ?' : '') . ' GROUP BY `city`, `candidate`', $city > 0 ? [$week, $city] : [$week]) as $r) {
        if (isset($names[-(int)$r['candidate']])) {
            $out[(int)$r['city']][$names[-(int)$r['candidate']]] = (int)$r['n'];
        }
    }
    return $out;
}

/** How the residents voted in an election, as far as it has been counted: [city => [poster key => n]]. */
function hall_polls(string $week, int $city = 0): array
{
    global $db;
    if (!hall_has_residents($week)) {
        return [];
    }
    $names = array_combine(array_column(hall_words()['folk'], 'n'), array_keys(hall_words()['folk']));
    $out = [];
    foreach ($db->all('SELECT `city`, `candidate`, `votes` FROM `v4_hall_polls` WHERE `week` = ? AND `candidate` <> 0' . ($city > 0 ? ' AND `city` = ?' : ''), $city > 0 ? [$week, $city] : [$week]) as $r) {
        $key = (int)$r['candidate'] > 0 ? 'u' . $r['candidate'] : ($names[-(int)$r['candidate']] ?? '');
        if ($key !== '') {
            $out[(int)$r['city']][$key] = (int)$r['votes'];
        }
    }
    return $out;
}

/** What the players and residents on the ballot have done for the crowds: [city => [crowd => [userid => points]]]. $mine is filled with [crowd => [points, points on $day]] of $userid, standing or not. */
function hall_favours(string $week, int $city = 0, int $userid = 0, string $day = '', array &$mine = []): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT `f`.`city`, `f`.`crowd`, `f`.`userid`, `f`.`pts`, `f`.`today`, `f`.`day`, `c`.`userid` AS `stands` FROM `v4_hall_favour` AS `f` LEFT JOIN `v4_hall_candidates` AS `c` ON `c`.`week` = `f`.`week` AND `c`.`userid` = `f`.`userid` AND `c`.`city` = `f`.`city`
                       WHERE `f`.`week` = ? AND (`c`.`userid` IS NOT NULL OR `f`.`userid` = ?)' . ($city > 0 ? ' AND `f`.`city` = ?' : ''), $city > 0 ? [$week, $userid, $city] : [$week, $userid]) as $r) {
        if ((int)$r['userid'] === $userid) {
            $mine[$r['crowd']] = [(int)$r['pts'], $r['day'] === $day ? (int)$r['today'] : 0];
        }
        if ($r['stands'] === null) {
            continue;
        }
        $out[(int)$r['city']][$r['crowd']][(int)$r['userid']] = (int)$r['pts'];
    }
    return $out;
}

/** The election in one city as it stands now, for the page. Four queries. 'mine': [crowd => [points, points today]] of $userid, standing or not. */
function hall_race(int $city, int $userid = 0, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $week = hall_ahead($city, $now);
    $mine = [];
    $favour = hall_favours($week, $city, $userid, date('Y-m-d', $now), $mine)[$city] ?? [];
    return hall_count($city, $week, hall_ballot($city, $week), hall_folk_votes($week, $city)[$city] ?? [], $favour, hall_gone($city, $now), hall_polls($week, $city)[$city] ?? []) + ['mine' => $mine];
}

/** A vote for one of the city's own. Null when counted, or why not. The same one vote a week, by the same key. */
function hall_vote_folk(int $userid, string $who, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $p = hall_folk($who);
    $week = hall_ahead($p['city'] ?? 0, $now);
    if ($p === null || !hall_is_new($week) || !isset(hall_race($p['city'], 0, $now)['posters'][$who])) {
        return $p !== null && hall_is_new($week) && isset(hall_ticket($p['city'], $week)[$who]) ? $p['name'] . ' has stepped back. Pick somebody who is standing.' : 'That name is not on the ballot in the city you are in.';
    }
    // they have no row on the ballot to hold, so the city's is held
    $why = hall_cast($userid, $week, -$p['n'], ['SELECT 1 FROM `cities` WHERE `cityid` = ? FOR UPDATE', [$p['city']]],
        'INSERT IGNORE INTO `v4_hall_votes` (`week`, `voter`, `city`, `candidate`, `at`) SELECT ?, `userid`, `location`, ?, ? FROM `users` WHERE `userid` = ? AND `location` = ? AND `level` >= ? AND `signedup` <= ?',
        [$week, -$p['n'], $now, $userid, $p['city'], MCC_HALL_VOTE_LEVEL, $now - MCC_HALL_VOTE_DAYS * 86400]);
    if ($why !== null) {
        return $why;
    }
    souls_nudge($userid, $who, 3, 1);                      // they hear about it
    return null;
}

/** The player did something a crowd cares about, in the city they are in. One statement; the most in a day is in it. */
function hall_favour(int $userid, int $city, string $deed, ?int $now = null): void
{
    $now ??= time();
    $did = [];
    foreach (hall_crowds($city) as $crowd => $name) {
        $did[] = [$city, $crowd, $userid, (int)(hall_words()['crowds'][$crowd]['deeds'][$deed] ?? 0)];
    }
    foreach (array_unique([hall_ahead($city, $now), hall_next_week($now)]) as $week) {       // with an election on today it counts there, and for Monday as it always does
        hall_is_new($week) && hall_favour_add($week, $did, $now);
    }
}

/** Write down what was done for the crowds, [[city, crowd, who, points], ...], no more in a day than anybody may. */
function hall_favour_add(string $week, array $did, int $now): void
{
    global $db;
    $rows = $with = [];
    foreach ($did as [$city, $crowd, $userid, $n]) {
        $n = min(MCC_HALL_FAVOUR_DAY, $n);
        if ($n > 0) {
            $rows[] = '(?, ?, ?, ?, ?, ?, ?)';
            array_push($with, $week, $city, $crowd, $userid, $n, $n, date('Y-m-d', $now));
        }
    }
    if ($rows) {
        // set left to right: `pts` is worked out from `today` and `day` as they were before
        $db->run('INSERT INTO `v4_hall_favour` (`week`, `city`, `crowd`, `userid`, `pts`, `today`, `day`) VALUES ' . implode(', ', $rows) . ' ON DUPLICATE KEY UPDATE
                  `pts` = `pts` + LEAST(VALUES(`today`), ? - IF(`day` = VALUES(`day`), LEAST(?, `today`), 0)), `today` = LEAST(?, IF(`day` = VALUES(`day`), `today`, 0) + VALUES(`today`)), `day` = VALUES(`day`)',
            [...$with, MCC_HALL_FAVOUR_DAY, MCC_HALL_FAVOUR_DAY, MCC_HALL_FAVOUR_DAY]);
    }
}

/** Only what a player does on a page of their own: nothing that pays out overnight, and nobody else's doing. */
function hall_deeds(int $userid, string $stat, int $added, int $total): void
{
    global $ir;
    static $all = null;
    $all ??= array_merge(...array_values(array_column(hall_words()['crowds'], 'deeds')));
    if ($added > 0 && isset($all[$stat]) && (int)($ir['userid'] ?? 0) === $userid) {
        hall_favour($userid, (int)$ir['location'], $stat);
    }
}

progress_listen('hall_deeds');

// ---- for the page

/** What each character on the ballot has done in the office here before: [id => a sentence]. No query when none is standing. */
function hall_folk_past(int $city, array $who): array
{
    global $db;
    $who = array_values(array_filter($who));
    $out = [];
    foreach ($who ? $db->all('SELECT `soul`, COUNT(*) AS `n`, MAX(`week`) AS `last`, SUM(`ousted` > 0) AS `out` FROM `v4_hall_terms` WHERE `city` = ? AND `soul` IN (' . implode(',', array_fill(0, count($who), '?')) . ') GROUP BY `soul`', [$city, ...$who]) : [] as $r) {
        $n = (int)$r['n'];
        $out[$r['soul']] = ' Don here ' . ($n === 1 ? 'once' : ($n === 2 ? 'twice' : "{$n} times")) . ' lately, last in week ' . (int)substr((string)$r['last'], 6) . ((int)$r['out'] > 0 ? ', and thrown out ' . ((int)$r['out'] === 1 ? 'once' : "{$r['out']} times") : '') . '.';
    }
    return $out;
}

/** The four crowds of the city, each with a placard for whoever it leans to, and where this player stands with it. */
function hall_crowds_html(array $race, int $userid, bool $here, bool $open): string
{
    if (!$race['crowds']) {
        return '';
    }
    $size = hall_crowd_size($race['voters']);
    if ($size === 0) {
        return "<p class='state'>" . ui_icon('users', 18) . ' ' . $race['voters'] . ' people have voted, so the crowds count for nothing now. It is down to the players.</p>';
    }
    $me = 'u' . $userid;
    $standing = isset($race['posters'][$me]);
    $o = "<div class='crowds'><h5>Who the city is leaning to</h5><p>Each crowd counts {$size}, a player&rsquo;s vote " . MCC_HALL_VOTE . '. ' . ($standing ? 'Do more for a crowd than anybody else since the election began, and it is yours.' : ($open ? 'What you do here counts from Monday, even if you only stand on Friday.' : 'They make up their minds at midnight.')) . '</p><ul>';
    foreach ($race['crowds'] as $key => $c) {
        $w = hall_words()['crowds'][$key];
        $p = $race['posters'][$c['to']] ?? null;
        [$mine, $today] = $race['mine'][$key] ?? [0, 0];
        $lead = $p === null ? 0 : $c['points'][$c['to']];
        $rest = array_slice($c['points'], 1, 1, true);
        $top = max(1, $lead, $mine);
        $face = $p === null ? '' : ($p['soul'] !== '' ? souls_face($p['soul'], 46) : art_face_img((int)$p['userid'], 46));
        $o .= "<li" . ($p !== null && $c['to'] === $me ? " class='mine'" : '') . "><div class='placard'>" . ($face !== '' ? "<span>{$face}</span>" : "<span class='none'>?</span>") . hall_heads(crc32($c['name'])) . "</div><div class='lean'><b>" . e($c['name']) . '</b><p>'
            . ($p === null ? 'Not coming out for anybody yet.' : ($c['to'] === $me ? 'With you' : 'Leaning to ' . e($p['soul'] !== '' ? hall_folk($p['soul'])['short'] : $p['username'])) . ", <span class='pt'>{$lead}</span>"
                . ($c['to'] === $me && $rest ? ' to ' . current($rest) . ' for ' . e(hall_short($race['posters'][key($rest)])) : '')) . '</p>'
            . ($c['to'] === $me ? '' : "<span class='you' style='--v:" . (int)round($mine * 100 / $top) . "%'><i></i></span><p class='yours'>You: <span class='pt'>{$mine}</span>" . ($here && $today > 0 ? ', ' . ($today >= MCC_HALL_FAVOUR_DAY ? 'all you can do today' : $today . ' of ' . MCC_HALL_FAVOUR_DAY . ' today') : '')
                . ($p !== null && !$standing && $here && $open && $mine >= $lead && $mine > 0 ? '. Stand, and they are yours.' : '') . '</p>')
            . '<small>They notice ' . $w['what'] . '.</small></div></li>';
    }
    return $o . '</ul></div>';
}

function hall_short(array $poster): string
{
    return $poster['soul'] !== '' ? hall_folk($poster['soul'])['short'] : (string)$poster['username'];
}

/** The backs of five heads, and their hats. */
function hall_heads(int $seed): string
{
    $r = art_random($seed & 0x3fffffff);
    $o = '';
    foreach ([14, 34, 72, 92, 53] as $i => $x) {
        $y = 30 + $r(0, 5) - ($i === 4 ? 0 : 3);
        $tone = $i === 4 ? '#4A464F' : ['#2C2A31', '#35302B', '#2B3036'][$r(0, 2)];
        $hat = [
            "M" . ($x - 12) . ' ' . ($y - 4) . 'h24l-5-3v-8h-14v8z', 'M' . ($x - 9) . ' ' . ($y - 5) . 'q9-13 18 0l4 2h-22z', 'M' . ($x - 9) . ' ' . $y . 'q-1-15 9-15t9 15z', 'M' . ($x - 11) . ' ' . ($y - 4) . 'h22q-3-11-11-11t-11 11z',
        ][$r(0, 3)];
        $o .= "<g fill='{$tone}'><path d='M" . ($x - 15) . " 60V" . ($y + 16) . 'q1-9 15-9t15 9V60z' . "'/><circle cx='{$x}' cy='{$y}' r='8'/><path d='{$hat}'/></g>";
    }
    return "<svg viewBox='0 0 106 60' aria-hidden='true'>{$o}</svg>";
}
