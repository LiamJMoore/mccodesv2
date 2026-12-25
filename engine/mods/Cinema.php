<?php
declare(strict_types=1);

/**
 * LMCodes: the Picture House (cinema.php). Every Monday the biggest things that really happened in the week become pictures: a title, a
 * poster, a cast, and four to eight silent scenes written from the game's own record. Players vote for the picture of the week.
 *
 * WHERE A PICTURE COMES FROM. Only from what the city was already told: a line on the Wire, or the record of the deed behind such a line
 * (cinema_deeds()). Failures are never filmed. The scripts are in engine/cinema/book.php, the drawing in CinemaArt.php. Players first, one
 * picture a player and one of each kind while there are enough; then residents' deeds, labelled; then house classics, which are made up.
 *
 * WHOSE NAME IS SHOWN (cinema_named()), and only ever to somebody who is logged in:
 *   - whoever the Wire named, unless they have said on films.php that films show a stand-in, or nothing;
 *   - somebody who was with them, or who came off worse, only if they agreed: for all films, or for this one, on its page.
 * Everybody else is "a stranger". A picture keeps people as numbers in a table of their own, so a change of mind works at once.
 * Outside the city there is only what a player films from it (replay_offer() below), under the rules of Replay.php.
 *
 * It pays nothing. The picture with the most votes gets its cast a brass usher, which stands on their profile (Showcase.php).
 */
const MCC_CINEMA_BILL = 5;                 // true pictures a week, at most
const MCC_CINEMA_LEAST = 4;                // pictures on the bill, at least: classics make up the number, and one is always there
const MCC_CINEMA_WEEKS = 26;               // weeks kept. Winners are kept for good
const MCC_CINEMA_SCENES = [4, 8];

function cinema_book(): array
{
    return once('cinema_book', fn (): array => require dirname(__DIR__) . '/cinema/book.php');
}

/** From its name in the wire to what a picture needs. kind => [how it reads, genre, how big it is: a number, or a function of what was found]. */
function cinema_reads(): array
{
    $log = fn (string $sum, float $by, int $most): int => (int)min($most, $by * log10(max(1, (int)preg_replace('/\D/', '', $sum))));
    return [
        ['fight', '/^beat .+ at the Battle Tent for (?<sum>\$[\d,]+)$/', 'tent', fn (array $m): int => 18 + $log($m['sum'], 4, 26)],
        ['fight', '/^mugged .+ for (?<sum>\$[\d,]+)$/', 'fight', fn (array $m): int => 18 + $log($m['sum'], 7, 48)],
        ['fight', '/^got the better of /', 'scrap', 16],
        ['fight', '/^(?:won|took .+ to) (?<belt>the .+?), past /', 'belt', 64],
        ['crime', '/^was chased across the city, and is not there any more$/', 'chase', 58],
        ['crime', '/^broke out of jail with (?<n>\d+ minutes?) still to serve$/', 'jail', fn (array $m): int => 40 + min(20, intdiv((int)$m['n'], 3))],
        ['crime', '/^ran the .+ into (?<to>.+) under the nose of the patrol$/', 'boat', 48],
        ['crime', '/^brought in (?<foe>.+), (?:who had not been seen in one place twice for a week|again)$/', 'hunter', 50],
        ['money', '/^won (?<sum>\$[\d,]+) in a street race at (?<place>.+)$/', 'race', fn (array $m): int => 16 + $log($m['sum'], 7, 46)],
        ['money', '/^bought an island and called it /', 'island', 68],
        ['money', '/^owns the first club in the city this week, /', 'club', 34],
        ['boss', '/^landed the last hit on (?<foe>.+?)\. (?<crowd>They did it alone|(?:(?<k>[\d,]+) players?|some of the Twelve)[^\d]* share).*$/', 'boss', fn (array $m): int => 66 + min(16, 2 * (int)str_replace(',', '', $m['k'] ?? '1'))],
        ['event', '/^is the new Don of (?<to>.+), on (?<n>[\d,]+ votes?)\. The policy: /', 'don', 70],
        ['event', '/^came up from the tunnels with (?<thing>.+), which is rare$/', 'relic', 42],
        ['event', '/^has found (?<thing>.+)\. There is only one$/', 'legend', 56],
        ['event', '/^finished the job at (?<place>.+), and it is held$/', 'crisis', 60],
        ['event', '/^owns the winner of /', 'horse', 62],
        ['heist', '/^brought (?<train>.+) in, with what it carried still on it$/', 'guard', 52],
        ['event', '/^(?<did>has their name over a shop at last|is known for their fists, as they always wanted|has been to the end of every line and come back|got the foreman\'s job, and the chair|lifted the anvil outside the smithy|was nodded at by the man with the hammer)$/', 'small', 14],
    ];
}

/** Deeds where everybody could work out who it was, whatever the credits say. */
const MCC_CINEMA_GUESS = ['don', 'war', 'club', 'legend', 'belt'];

/** A deed as the rest of this file passes it on. 'find' => the row behind it, looked for only if it is chosen. */
function cinema_deed(string $genre, int $star, int $size, int $at, int $city, array $vars, ?Closure $find = null): array
{
    return ['genre' => $genre, 'star' => $star, 'size' => $size, 'at' => $at, 'city' => $city, 'vars' => $vars, 'find' => $find];
}

/** Everything the city was told between two times that could be a picture, biggest first, players before residents. About ten queries, once a week. */
function cinema_deeds(int $from, int $to, string $week): array
{
    global $db;
    $out = [];
    $plain = fn (string $s): string => replay_utf($s);
    foreach ($db->all('SELECT `kind`, `userid`, `city`, `text`, `at` FROM `v4_wire` WHERE `at` > ? AND `at` <= ? AND `userid` > 0 ORDER BY `id` DESC LIMIT ' . MCC_WIRE_KEEP, [$from, $to]) as $w) {
        foreach (cinema_reads() as [$kind, $reads, $genre, $size]) {
            if ($kind !== $w['kind'] || !preg_match($reads, (string)$w['text'], $m)) {
                continue;
            }
            $vars = array_map($plain, array_filter($m, is_string(...), ARRAY_FILTER_USE_KEY));
            $u = (int)$w['userid'];
            $at = (int)$w['at'];
            $out[] = cinema_deed($genre, $u, is_int($size) ? $size : $size($m), $at, (int)$w['city'], $vars, match ($genre) {
                'fight', 'tent' => fn (): ?array => cinema_kind_of('fight', $u, (int)$db->value("SELECT `id` FROM `v4_fights` WHERE `attacker` = ? AND `state` = 'done' AND `ended` BETWEEN ? AND ? ORDER BY `id` DESC LIMIT 1", [$u, $at - 5, $at + 5], 0)),
                'race' => fn (): ?array => cinema_kind_of('duel', $u, (int)$db->value("SELECT `id` FROM `v4_motor_duels` WHERE `winner` = ? AND `status` = 'done' AND `closed` BETWEEN ? AND ? ORDER BY `id` DESC LIMIT 1", [$u, $at - 5, $at + 5], 0)),
                'chase' => fn (): ?array => cinema_chase($u, $at),
                default => null,
            });
            break;
        }
    }
    foreach ($db->all("SELECT `id`, `leader`, `city`, `job`, `result`, `ended` FROM `v4_scores` WHERE `state` = 'done' AND `ended` > ? AND `ended` <= ? ORDER BY `id` DESC LIMIT 40", [$from, $to]) as $r) {
        $did = json_decode((string)$r['result'], true) ?: [];
        if ((int)($did['grade'] ?? 0) >= 3) {
            $id = (int)$r['id'];
            $u = (int)$r['leader'];
            $out[] = cinema_deed('score', $u, 62 + 5 * (int)$did['grade'] + (int)min(24, 3 * log10(max(1, (int)$did['total']))) + (empty($did['first']) ? 0 : 20), (int)$r['ended'], (int)$r['city'],
                ['sum' => money_formatter((int)$did['total']), 'place' => $plain(score_place($r['job'])['name'])], fn (): ?array => cinema_kind_of('score', $u, $id));
        }
    }
    foreach ($db->all("SELECT * FROM `v4_heists` WHERE `state` = 'won' AND `ended` > ? AND `ended` <= ? ORDER BY `take` DESC LIMIT 6", [$from, $to]) as $r) {
        if (isset(MCC_HEIST_JOBS[$r['job']])) {
            $out[] = cinema_deed('heist', (int)$r['leader'], 30 + (int)min(46, 8 * log10(max(1, (int)$r['take']))), (int)$r['ended'], (int)$r['city'], ['sum' => money_formatter((int)$r['take']), 'job' => MCC_HEIST_JOBS[$r['job']]['name']], fn (): ?array => cinema_heist($r));
        }
    }
    foreach ($db->all("SELECT `id`, `leader`, `result`, `ended`, `named` FROM `v4_rail_bands` WHERE `state` = 'done' AND `leader` > 0 AND `ended` > ? AND `ended` <= ? ORDER BY `id` DESC LIMIT 20", [$from, $to]) as $r) {
        $home = (int)((json_decode((string)$r['result'], true) ?: [])['home'] ?? 0);
        if ($home > 0) {
            $out[] = cinema_deed('train', (int)$r['leader'], 50 + intdiv($home, 3), (int)$r['ended'], 0, [], fn (): ?array => cinema_kind_of('train', (int)$r['leader'], (int)$r['id'], (int)$r['named'] !== 1));
        }
    }
    foreach ($db->all("SELECT `w`.`a_name`, `w`.`b_name`, `w`.`a_score`, `w`.`b_score`, `w`.`state`, `w`.`ended`, `g`.`gangPRESIDENT` FROM `v4_wars` AS `w` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = IF(`w`.`state` = 'a', `w`.`a`, `w`.`b`)
                       WHERE `w`.`state` IN ('a', 'b') AND `w`.`ended` > ? AND `w`.`ended` <= ? ORDER BY `w`.`a_score` + `w`.`b_score` DESC LIMIT 4", [$from, $to]) as $r) {
        $score = [(int)$r['a_score'], (int)$r['b_score']];
        rsort($score);
        $names = [$plain(gang_plain($r['a_name'])), $plain(gang_plain($r['b_name']))];
        [$win, $lose] = $r['state'] === 'a' ? $names : array_reverse($names);
        $out[] = cinema_deed('war', (int)$r['gangPRESIDENT'], 44 + min(40, 2 * array_sum($score)), (int)$r['ended'], 0, ['gang' => $win, 'foe' => $lose, 'score' => "{$score[0]} to {$score[1]}"]);
    }
    foreach (ladder_winners(turf_week((int)strtotime($week) - 86400)) as $band => $r) {
        $out[] = cinema_deed('rise', (int)$r['userid'], 38 + (int)min(24, 6 * log10(max(1, (int)$r['points']))), $to, 0, ['class' => lcfirst(ladder_band_name($band)), 'n' => (string)$r['level']]);
    }
    // who may be in one at all: staff are left out where they are left off the boards
    $ids = array_values(array_unique(array_filter(array_column($out, 'star'))));
    $who = $ids ? array_column($db->all('SELECT `u`.`userid`, `u`.`user_level`, `u`.`location` FROM `users` AS `u` WHERE `u`.`fedjail` = 0 AND `u`.`userid` IN (' . implode(',', array_fill(0, count($ids), '?')) . ')' . staff_off_boards('u'), $ids), null, 'userid') : [];
    $good = [];
    foreach ($out as $d) {
        if (isset($who[$d['star']])) {
            $good[] = ['resident' => (int)$who[$d['star']]['user_level'] === 0, 'city' => $d['city'] ?: (int)$who[$d['star']]['location']] + $d;
        }
    }
    usort($good, fn (array $a, array $b): int => [$a['resident'], $b['size'], $a['at'], $a['star']] <=> [$b['resident'], $a['size'], $b['at'], $b['star']]);
    return $good;
}

/** The order they are asked in: the best of each kind first, one for each star, then the rest. Nobody stars twice in a week. */
function cinema_order(array $deeds): array
{
    $seen = $first = $rest = [];
    foreach ($deeds as $d) {
        $key = ($d['resident'] ? 'r' : 'p') . $d['genre'];
        isset($seen[$key]) ? $rest[] = $d : $first[] = $d;
        $seen[$key] = true;
    }
    $all = [...$first, ...$rest];
    usort($all, fn (array $a, array $b): int => $a['resident'] <=> $b['resident']);                    // stable: the order above holds inside each
    return $all;
}

/** People and lines from a film the game already knows how to make of this (Replay.php), which has names out of its words already. */
function cinema_kind_of(string $kind, int $star, int $ref, bool $hide = false): ?array
{
    $t = $ref > 0 ? replay_look($star, $kind, $ref) : '';
    if (!is_array($t)) {
        return null;
    }
    $people = [];
    foreach ($t['people'] as $n => $p) {
        $u = (int)($p['u'] ?? 0);
        $people[$n] = $u === 0 || !empty($p['mask']) || ($hide && $u === $star) ? ['name' => (string)($p['name'] ?? ($kind === 'train' ? 'a band with no name' : 'somebody'))]
            : ['u' => $u, 'role' => $u === $star ? 'star' : (in_array($kind, ['fight', 'duel'], true) ? 'lost' : 'with'), 'was' => $p['was'] ?? []];
    }
    $lines = match ($kind) {
        'fight' => cinema_blows($t['data']['blows']),
        'train' => cinema_few(array_map(fn (array $x): array => [$x[2], $x[3] !== '' || $x[0] === 'wait'], $t['data']['shots']), 6),
        'score' => cinema_few(array_map(fn (array $l): array => [$l[1], $l[2] !== ''], $t['data']['lines']), 5),
        'duel' => cinema_few(array_map(fn (string $x, int $i): array => [$x, $i === 5], $t['data']['lines'], array_keys($t['data']['lines'])), 4),
    };
    return ['people' => $people, 'lines' => $lines, 'vars' => $kind === 'fight' ? [] : ['place' => (string)($t['where'] ?? '')], 'titles' => $kind === 'train' ? array_slice($t['titles'], 1) : []];
}

/** So many of these lines, in their order: the first, the last, and those that matter ([words, does it matter]) before those that do not. */
function cinema_few(array $lines, int $most): array
{
    $seen = $keep = [];
    foreach ($lines as $i => [$words]) {
        $end = substr($words, -22);                      // two people going by a guard are one scene, not two
        if ($words === '' || isset($seen[$end]) || strlen($words) > 210) {
            unset($lines[$i]);
        }
        $seen[$end] = true;
    }
    $last = array_key_last($lines);
    foreach ([1, 0] as $big) {
        $some = array_keys(array_filter($lines, fn (array $l, int $i): bool => (int)($l[1] || $i === $last || $i === array_key_first($lines)) === $big, ARRAY_FILTER_USE_BOTH));
        $room = max(0, $most - count($keep));
        for ($i = 0; $i < min($room, count($some)); $i++) {                 // spread over the whole of it, not the first few
            $keep[$some[count($some) <= $room ? $i : intdiv($i * (count($some) - 1), max(1, $room - 1))]] = true;
        }
    }
    ksort($keep);
    return array_values(array_map(fn (int $i): string => $lines[$i][0], array_keys($keep)));
}

/** Four blows of a fight: the first that landed, the best on the way, and the last. */
function cinema_blows(array $blows): array
{
    $last = array_key_last($blows);
    $out = [];
    foreach ($blows as $i => $b) {
        $b['r'] !== 'miss' && ($out[] = [$b['say'], $b['r'] === 'crit' || $i === $last]);
    }
    return cinema_few($out, 4);
}

function cinema_heist(array $h): ?array
{
    global $db;
    $job = MCC_HEIST_JOBS[$h['job']];
    $people = [['u' => (int)$h['leader'], 'role' => 'star', 'part' => '']];
    $at = [(int)$h['leader'] => 0];
    $hands = 0;
    foreach ($db->all('SELECT `userid`, `role` FROM `v4_heist_crew` WHERE `heist` = ? ORDER BY `joined`, `role`', [(int)$h['id']]) as $c) {
        $u = (int)$c['userid'];
        $part = MCC_HEIST_ROLES[$c['role']]['name'] ?? '';
        if ($u === (int)$h['leader']) {
            $people[0]['part'] = $part;
        } elseif ($u > 0) {
            $at[$u] = count($people);
            $people[] = ['u' => $u, 'role' => 'with', 'part' => $part];
        } else {
            $hands++;
        }
    }
    $lines = [];
    foreach (json_decode((string)$h['log'], true) ?: [] as $l) {
        $phase = $job['phases'][$l['phase']] ?? null;
        $way = $phase['ways'][$l['way'] ?? ''] ?? null;
        if ($way !== null) {
            $by = isset($at[(int)($l['by'] ?? 0)]) ? '{' . $at[(int)$l['by']] . '}' : 'One of the crew';
            $lines[] = "{$phase['name']}. {$way[0]}. {$way[1]} " . $by . ($l['ok'] ? [' makes it look easy.', ' has done this before.', ' is quick about it.'] : [' has had better evenings, but nobody turns back.', ' makes rather a noise.', ' gets there in the end.'])[count($lines) % 3];
        }
    }
    $n = count($people) + $hands;
    return ['people' => $people, 'lines' => $lines, 'vars' => ['many' => $n === 1 ? 'One' : $n . ' are'], 'titles' => []];
}

/** A clean escape, turning by turning, as it was driven. */
function cinema_chase(int $userid, int $at): ?array
{
    global $db;
    $c = $db->row("SELECT `log` FROM `v4_chases` WHERE `userid` = ? AND `state` = 'clean' AND `touched` BETWEEN ? AND ? ORDER BY `id` DESC LIMIT 1", [$userid, $at - 5, $at + 5]);
    $lines = [];
    foreach (json_decode((string)($c['log'] ?? ''), true) ?: [] as [$turn, $key, $ok]) {
        $t = chase_turns()[$turn] ?? null;
        $way = $t['ways'][$key]['label'] ?? null;
        if ($way !== null) {
            $lines[] = [rtrim((string)$t['title'], '.') . '. &quot;' . rtrim((string)$way, '.') . '.&quot; ' . ($ok ? ['It works.', 'It works, just.', 'The bell gets quieter.'] : ['It does not work.', 'That could have gone better.', 'The bell gets louder.'])[count($lines) % 3], !$ok];
        }
    }
    return $lines ? ['people' => [['u' => $userid, 'role' => 'star']], 'lines' => array_map(fn (string $s): string => html_entity_decode($s, ENT_QUOTES, 'UTF-8'), cinema_few($lines, 4)), 'vars' => [], 'titles' => []] : null;
}

/** Shoot it: the row and its people, or null when what is behind it is gone. $seed settles which of the words are used. */
function cinema_shoot(array $deed, int $seed): ?array
{
    $g = cinema_book()[$deed['genre']];
    $got = $deed['find'] === null ? null : ($deed['find'])();
    if ($deed['find'] !== null && $got === null && in_array($deed['genre'], ['score', 'heist', 'train'], true)) {
        return null;                                      // these say too little without the record of the night
    }
    $people = $got['people'] ?? [['u' => $deed['star'], 'role' => 'star'], ...(in_array($deed['genre'], ['fight', 'tent'], true) ? [['name' => 'Somebody else']] : [])];
    $n = count($people);
    $vars = array_filter($got['vars'] ?? []) + $deed['vars'] + ['city' => replay_utf(city_name($deed['city'])), 'when' => date('l', $deed['at']) . [' night', ' morning', ' afternoon', ' evening'][min(3, intdiv((int)date('G', $deed['at']), 6))], 'many' => $n === 1 ? 'One' : "{$n} are"];
    $vars['foe'] ??= '{1}';
    $vars['crowd'] = str_ends_with($vars['crowd'] ?? '', 'alone') ? 'Nobody else will come out. It is one against the lot.' : (isset($vars['k']) ? ($vars['k'] === '1' ? 'One other has had a go at it already.' : 'It has taken blows from ' . $vars['k'] . ' people, and is still standing there.') : '');
    if ($deed['genre'] === 'boss' && isset($vars['k'])) {
        $vars['crowd'] = "{$vars['k']} people have had a hand in it by the end.";
    }
    isset($vars['to']) && $vars['city'] = $vars['to'];
    $r = art_random($seed % 90000 + 3);
    $say = fn (string $s): string => ucfirst((string)preg_replace_callback('/\[(\w+)\]/', fn (array $m): string => ($x = (string)($vars[$m[1][0]] ?? 'it')) && $m[0][1] > 2 && $s[$m[0][1] - 2] !== '.' && str_starts_with($x, 'The ') ? lcfirst($x) : $x, $s, -1, $did, PREG_OFFSET_CAPTURE));
    $frames = [];
    $true = $got['lines'] ?? [];
    foreach ($g['frames'] as $f) {
        if ($f[0] === '@') {
            foreach ($true as $i => $line) {
                [$set, $wash, $on] = $g['stage'][$i % count($g['stage'])];
                if (in_array($deed['genre'], ['fight', 'tent'], true) && $i === count($true) - 1) {
                    [$set, $wash, $on] = [$set, 'rose', '0:300:stand 1:540:down'];
                } elseif (in_array($deed['genre'], ['fight', 'tent'], true) && str_starts_with($line, '{1}')) {      // whoever the line is about is the one who swings
                    [$wash, $on] = ['night', '1:540:strike< 0:310:reel *burst:416'];
                }
                $frames[] = ['set' => $set, 'wash' => $wash, 'on' => $on, 'say' => ucfirst($line)];
            }
            continue;
        }
        $line = $f[3][$r(0, count($f[3]) - 1)];
        $frames[] = ['set' => $f[0], 'wash' => $f[1], 'on' => $f[2], 'say' => $say($line)];
    }
    $frames = array_slice($frames, 0, MCC_CINEMA_SCENES[1]);
    if (count($frames) < MCC_CINEMA_SCENES[0]) {           // a short record: a last look at whoever it is about
        $frames[] = ['set' => 'street', 'wash' => 'amber', 'on' => '0:400:stand', 'say' => '{0}, ' . $vars['city'] . ', ' . $vars['when'] . '.'];
        count($frames) < MCC_CINEMA_SCENES[0] && array_unshift($frames, ['set' => 'street', 'wash' => 'night', 'on' => 'm:250:stand w:560:fold<', 'say' => $vars['city'] . ', where nothing ever happens, on a ' . strtok($vars['when'], ' ') . '.']);
    }
    $titles = [...$g['titles'], ...($got['titles'] ?? [])];
    return ['genre' => $deed['genre'], 'title' => substr($say($titles[$r(0, count($titles) - 1)]), 0, 160), 'people' => $people, 'size' => $deed['size'], 'city' => $deed['city'], 'at' => $deed['at'], 'house' => 0,
        'frames' => $frames, 'also' => array_map(fn (array $a): array => [$say($a[0]), $say($a[1])], $g['also'])];
}

function cinema_classic(int $n): array
{
    $all = array_filter(cinema_book(), fn (array $g): bool => isset($g['classic']));
    $key = array_keys($all)[$n % count($all)];
    $g = $all[$key];
    return ['genre' => $key, 'title' => $g['titles'][0], 'people' => array_map(fn (string $x): array => ['name' => $x], $g['cast']), 'size' => 0, 'city' => 0, 'at' => 0, 'house' => 1,
        'frames' => array_map(fn (array $f): array => ['set' => $f[0], 'wash' => $f[1], 'on' => $f[2], 'say' => $f[3][0]], $g['frames']), 'also' => $g['also']];
}

/**
 * See that this week has a bill: count last week's votes, give out the ushers, and shoot the new pictures. However many ask at once, it is done once:
 * they queue for one row, and whoever comes second finds it done.
 */
function cinema_ready(?int $now = null): bool
{
    global $db;
    $now ??= time();
    $week = turf_week($now);
    if ($db->value('SELECT 1 FROM `v4_pictures` WHERE `week` = ? LIMIT 1', [$week]) !== null) {
        return false;
    }
    $made = $db->transaction(function () use ($db, $now, $week): bool {
        $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_cinema_week' FOR UPDATE");
        if ($db->value('SELECT 1 FROM `v4_pictures` WHERE `week` = ? LIMIT 1 FOR UPDATE', [$week]) !== null) {
            return false;
        }
        cinema_count($week);
        $from = max($now - 7 * 86400, (int)$db->value('SELECT MAX(`made`) FROM `v4_pictures` WHERE `made` <= ?', [$now], 0));
        $bill = $stars = [];
        foreach (cinema_order(cinema_deeds($from, $now, $week)) as $d) {
            if (count($bill) >= MCC_CINEMA_BILL) {
                break;
            }
            $p = isset($stars[$d['star']]) ? null : cinema_shoot($d, crc32("{$week}{$d['genre']}{$d['star']}{$d['at']}"));
            if ($p === null || replay_tells(['title' => $p['title']], ['people' => $p['people'], 'data' => $p['frames']], 0, false)) {
                continue;                                      // a name left in the words: this one is not shown
            }
            $stars[$d['star']] = true;
            $bill[] = $p;
        }
        $turn = intdiv((int)strtotime($week), 7 * 86400);
        for ($i = 0, $n = max(1, MCC_CINEMA_LEAST - count($bill)); $i < $n; $i++) {
            $bill[] = cinema_classic($turn * 3 + $i);
        }
        foreach ($bill as $place => $p) {
            $id = $db->insert('v4_pictures', ['week' => $week, 'place' => $place, 'genre' => $p['genre'], 'title' => $p['title'], 'size' => $p['size'], 'house' => $p['house'], 'city' => $p['city'], 'at' => $p['at'], 'made' => $now,
                'data' => json_encode(['people' => array_map(fn (array $x): array => array_intersect_key($x, isset($x['u']) ? ['part' => 1] : ['name' => 1, 'part' => 1]), $p['people']), 'frames' => $p['frames'], 'also' => $p['also']], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)]);
            foreach ($p['people'] as $n => $x) {
                if (isset($x['u'])) {
                    $db->insert('v4_picture_cast', ['picture' => $id, 'n' => $n, 'userid' => $x['u'], 'role' => $x['role']]);
                }
            }
        }
        $db->exec('DELETE FROM `v4_picture_cast` WHERE `prize` = 0 AND `picture` IN (SELECT `id` FROM `v4_pictures` WHERE `week` < ? AND `state` <> \'won\')', [$old = turf_week($now - MCC_CINEMA_WEEKS * 7 * 86400)]);
        $db->exec("DELETE FROM `v4_pictures` WHERE `week` < ? AND `state` <> 'won'", [$old]);
        $db->exec('DELETE FROM `v4_picture_votes` WHERE `week` < ?', [$old]);
        $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_cinema_week'", [$week]);
        return true;
    });
    if ($made) {
        foreach ($db->all('SELECT `c`.`userid`, `c`.`role`, `c`.`picture` FROM `v4_picture_cast` AS `c` INNER JOIN `v4_pictures` AS `p` ON `p`.`id` = `c`.`picture` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `u`.`user_level` > 0 WHERE `p`.`week` = ?', [$week]) as $c) {
            event_add((int)$c['userid'], ($c['role'] === 'lost' ? 'Something that happened to you' : 'Something you did') . " is at the Picture House this week. <a href='cinema.php?p={$c['picture']}'>See it, and choose whether your name is on it</a>.");
        }
    }
    return $made;
}

/** Count the week that is over and give its winners their ushers. The caller holds the row everybody queues for. No votes, no usher; a draw goes to the bigger deed. */
function cinema_count(string $week): void
{
    global $db;
    $last = $db->value('SELECT MAX(`week`) FROM `v4_pictures` WHERE `week` < ?', [$week]);
    if ($last === null || $db->value("SELECT 1 FROM `v4_pictures` WHERE `week` = ? AND `state` = 'won'", [$last]) !== null) {
        return;
    }
    $db->exec('UPDATE `v4_pictures` SET `votes` = (SELECT COUNT(*) FROM `v4_picture_votes` WHERE `picture` = `v4_pictures`.`id`) WHERE `week` = ?', [$last]);
    $top = $db->row("SELECT `id`, `house` FROM `v4_pictures` WHERE `week` = ? AND `state` = 'on' AND `votes` > 0 ORDER BY `votes` DESC, `size` DESC, `place` LIMIT 1", [$last]);
    if ($top === null || $db->exec("UPDATE `v4_pictures` SET `state` = 'won' WHERE `id` = ? AND `state` = 'on'", [$top['id']]) !== 1) {
        return;
    }
    $db->exec('UPDATE `v4_picture_cast` SET `prize` = 1 WHERE `picture` = ?', [$top['id']]);
    foreach ($db->all('SELECT `c`.`userid`, `c`.`role` FROM `v4_picture_cast` AS `c` INNER JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` AND `u`.`user_level` > 0 WHERE `c`.`picture` = ?', [$top['id']]) as $c) {
        event_add((int)$c['userid'], "<a href='cinema.php?p={$top['id']}'>Your picture</a> was the city's favourite. There is a brass usher in it for you" . ($c['role'] === 'star' ? ', and it is on your profile.' : '. It stands on your profile if you let your name be shown.'));
    }
}

/** Whether a name may be on the screen. $c is a row of the cast with 'user_level' and 'shown', which is null for somebody who has never been asked. */
function cinema_named(array $c): bool
{
    return match (true) {
        $c['username'] === null => false,
        (int)$c['user_level'] === 0 => true,                                   // a resident
        (int)$c['credit'] > 0 => (int)$c['credit'] === 1,
        $c['shown'] !== null => $c['shown'] === 'name',
        default => $c['role'] === 'star',
    };
}

/**
 * Pictures as they may be shown now: two queries and the faces. Each gets 'cast' [n => ['name', 'real', 'look', 'id' (0 for a stranger), 'resident', 'part', 'role']],
 * 'me' (the viewer's own row in it, or null), 'title', 'frames' and 'also'. Words are UTF-8, for replay_html().
 */
function cinema_show(array $rows, int $viewer): array
{
    global $db;
    if (!$rows) {
        return [];
    }
    $who = $faces = [];
    foreach ($db->all('SELECT `c`.*, `u`.`username`, `u`.`user_level`, `f`.`shown` FROM `v4_picture_cast` AS `c` LEFT JOIN `users` AS `u` ON `u`.`userid` = `c`.`userid` LEFT JOIN `v4_replay_faces` AS `f` ON `f`.`userid` = `c`.`userid`
                       WHERE `c`.`picture` IN (' . implode(',', array_map(fn (array $r): int => (int)$r['id'], $rows)) . ') ORDER BY `c`.`n`') as $c) {
        $who[(int)$c['picture']][(int)$c['n']] = $c;
        cinema_named($c) && ($faces[] = (int)$c['userid']);
    }
    looks_prime($faces);
    $out = [];
    foreach ($rows as $r) {
        $d = json_decode((string)$r['data'], true) ?: [];
        $cast = [];
        $strange = 0;
        $r['me'] = null;
        foreach ($d['people'] ?? [] as $n => $x) {
            $c = $who[(int)$r['id']][$n] ?? null;
            $stand = replay_standin("p{$r['id']}", $n)['look'];
            $one = ['id' => 0, 'resident' => false, 'part' => (string)($x['part'] ?? ''), 'role' => (string)($c['role'] ?? 'house')];
            if ($c !== null && (int)$c['userid'] === $viewer) {
                $r['me'] = $c + ['named' => cinema_named($c)];
            }
            if ($c !== null && cinema_named($c)) {
                $one = ['name' => replay_utf((string)$c['username']), 'real' => true, 'look' => look_colours((int)$c['userid']), 'id' => (int)$c['userid'], 'resident' => (int)$c['user_level'] === 0] + $one;
            } elseif ($c === null && isset($x['name'])) {
                $one = ['name' => (string)$x['name'], 'real' => true, 'look' => $stand] + $one;
            } else {
                $one = ['name' => ['a stranger', 'another stranger', 'a third stranger', 'one more stranger'][min(3, $strange++)], 'real' => false, 'look' => $stand] + $one;
            }
            $cast[$n] = $one;
        }
        $r['cast'] = $cast;
        $r['title'] = cinema_say((string)$r['title'], $cast);
        $r['frames'] = array_map(fn (array $f): array => ['say' => cinema_say($f['say'], $cast)] + $f, $d['frames'] ?? []);
        $r['also'] = $d['also'] ?? [];
        unset($r['data']);
        $out[] = $r;
    }
    return $out;
}

/** replay_say(), for words that may be a title or a whole sentence. */
function cinema_say(string $text, array $cast): string
{
    $s = replay_say($text, $cast);
    return isset($text[0]) && $text[0] === '{' && ($cast[(int)substr($text, 1)]['id'] ?? 0) === 0 ? ucfirst($s) : $s;
}

/** The bill of a week, and the favourites of every week since $since. One query. */
function cinema_bill(string $week, string $since): array
{
    global $db;
    return $db->all("SELECT * FROM `v4_pictures` WHERE (`week` = ? AND `state` <> 'off') OR (`week` >= ? AND `state` = 'won') ORDER BY `week` DESC, `place`", [$week, $since]);
}

/** [picture => votes] of a week, and the viewer's own as 'mine'. One query. */
function cinema_votes(string $week, int $userid): array
{
    global $db;
    $out = ['mine' => 0];
    foreach ($db->all('SELECT `picture`, COUNT(*) AS `n`, SUM(`userid` = ?) AS `me` FROM `v4_picture_votes` WHERE `week` = ? GROUP BY `picture`', [$userid, $week]) as $v) {
        $out[(int)$v['picture']] = (int)$v['n'];
        (int)$v['me'] > 0 && $out['mine'] = (int)$v['picture'];
    }
    return $out;
}

/** One vote a player a week, which they can move until the week is over. Null, or why not. */
function cinema_vote(int $userid, int $id, ?int $now = null): ?string
{
    global $db;
    $now ??= time();
    $cast = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_picture_cast` WHERE `picture` = ?', [$id]), 'userid'));
    if (in_array($userid, $cast, true)) {
        return 'You are in it. Vote for somebody else\'s.';
    }
    foreach (array_keys($cast ? accounts_shared([$userid, ...$cast]) : []) as $pair) {
        if (in_array((string)$userid, explode('-', (string)$pair), true)) {
            return 'Somebody in it plays from the same place as you do. Vote for another.';
        }
    }
    return $db->transaction(function () use ($db, $userid, $id, $now): ?string {
        $db->value("SELECT `conf_value` FROM `settings` WHERE `conf_name` = 'engine_cinema_week' LOCK IN SHARE MODE");      // not while it is being counted
        $p = $db->row("SELECT `week` FROM `v4_pictures` WHERE `id` = ? AND `state` = 'on'", [$id]);
        if ($p === null || $p['week'] !== turf_week($now) || $db->value('SELECT 1 FROM `v4_pictures` WHERE `week` > ? LIMIT 1', [$p['week']]) !== null) {
            return 'That one is not on this week\'s bill.';
        }
        $db->run('INSERT INTO `v4_picture_votes` (`week`, `userid`, `picture`, `at`) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE `picture` = VALUES(`picture`), `at` = VALUES(`at`)', [$p['week'], $userid, $id, $now]);
        return null;
    });
}

/** Their ushers, counted in somebody else's query about a player: `me`.`id`. By the rule in cinema_named(). */
const MCC_CINEMA_WON = "(SELECT COUNT(*) FROM `v4_picture_cast` AS `pc` LEFT JOIN `v4_replay_faces` AS `pf` ON `pf`.`userid` = `pc`.`userid` WHERE `pc`.`userid` = `me`.`id` AND `pc`.`prize` = 1
    AND (`pc`.`credit` = 1 OR (`pc`.`credit` = 0 AND (`pf`.`shown` = 'name' OR (`pf`.`shown` IS NULL AND `pc`.`role` = 'star')))))";

/** Runs as each page draws its skyline; almost always one comparison. The first page of a new week has the bill made once that page is sent. */
function cinema_tick(array $ir): string
{
    global $db, $set;
    $week = turf_week();
    $was = (string)($set['engine_cinema_week'] ?? $week);
    if ($was !== $week && $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'engine_cinema_week' AND `conf_value` = ?", [$week, $was]) === 1) {
        register_shutdown_function(fn () => backstage(fn () => cinema_ready()));
    }
    return '';
}

$GLOBALS['mcc_scene_notes'] ??= [];
array_unshift($GLOBALS['mcc_scene_notes'], 'cinema_tick');

/** A picture, taken home: somebody who is in one makes a film of it for anybody with the link, under the rules in Replay.php. */
$GLOBALS['mcc_replay_kinds']['picture'] = [
    'name' => 'A picture from the Picture House',
    'take' => function (int $userid, int $ref): array|string {
        global $db;
        $p = $db->row("SELECT * FROM `v4_pictures` WHERE `id` = ? AND `state` <> 'off' AND `house` = 0", [$ref]);
        $cast = $p === null ? [] : array_column($db->all('SELECT `n`, `userid` FROM `v4_picture_cast` WHERE `picture` = ?', [$ref]), 'userid', 'n');
        if (!in_array($userid, array_map('intval', $cast), true)) {
            return 'There is no film of that. It has to be a picture you are in.';
        }
        $d = json_decode((string)$p['data'], true);
        $people = array_map(fn (array $x, int $n): array => isset($cast[$n]) ? ['u' => (int)$cast[$n]] : ['name' => (string)($x['name'] ?? 'Somebody')], $d['people'], array_keys($d['people']));
        return ['people' => $people, 'where' => replay_utf(city_name((int)$p['city'])), 'at' => (int)$p['at'], 'titles' => [(string)$p['title']],
            'data' => ['frame' => array_diff_key($d['frames'][count($d['frames']) >> 1], ['say' => 1]), 'seed' => $ref, 'shots' => array_map(fn (array $f): array => ['say' => $f['say'], 'ms' => 3600], $d['frames'])]];
    },
    'recent' => function (int $userid): array {
        global $db;
        return array_map(fn (array $r): array => [(int)$r['id'], 'Your part in a picture of ' . date('j F', (int)$r['made']), (int)$r['made']], $db->all("SELECT `p`.`id`, `p`.`made` FROM `v4_picture_cast` AS `c` INNER JOIN `v4_pictures` AS `p` ON `p`.`id` = `c`.`picture` AND `p`.`state` <> 'off' WHERE `c`.`userid` = ? ORDER BY `c`.`picture` DESC LIMIT 3", [$userid]));
    },
    'stage' => fn (array $film): string => "<path d='M0 0H1200V630H0z' fill='#0B0B0D'/><g transform='translate(0 -120) scale(1.5)'>" . cinema_scene($film['show']['frame'], $film['cast'], (int)$film['show']['seed']) . '</g>',
];
