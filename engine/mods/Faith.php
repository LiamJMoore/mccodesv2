<?php
declare(strict_types=1);

/**
 * LMCodes: what residents believe about whoever is above them (faith.php for everybody, staff_faith.php for administrators). All of it is made up, and none of it is about anything outside the game.
 * A FAITH (v4_faiths) has a creed (engine/faith/creeds.php) and whoever holds with it. Three have always been there: one says Old Man Harrow is owed everything, one that he is only a landlord, one waits
 * for somebody better. Others are founded, or split off. A good many people believe nothing, and that is an opinion too.
 *
 * WHO BELIEVES WHAT (v4_believers) is worked out and never drawn: trade, temper, whom they married, who brought them up, the chapel in their city, and what has happened. faith_look() goes round
 * everybody a few at a time. Something that happens (faith_happened()) is one row, and each of them feels it when their turn comes: that is how ten thousand people hear of a flood for the price of a line.
 *
 * WHAT IS WHERE. FaithChapels.php: chapels, preachers, the plate, feasts, splits, feuds, and a preacher at City Hall. FaithPrayers.php: what they pray for and what comes of an answer.
 * FaithHand.php: what an administrator does besides. FaithPew.php: players. FaithView.php and FaithRoom.php: the two pages.
 *
 * PLAYERS. None is ever a believer, a preacher or in a prayer. They sit in a pew (v4_faith_players), for company. Nothing here gives a player anything that can be spent, or takes anything from one.
 * THE PUBLIC RECORD says what happened and never that anybody asked for it. Who did is in v4_faith_acts and in the staff log.
 *
 * WHAT IT COSTS A HOST. Two house steps: faith_step() does one small thing a minute, and FaithPrayers.php has the other. Locks: people, then their savings, then a chapel, then v4_believers, then a faith.
 */
const MCC_FAITH_EVERY = 60;                // seconds between two steps
const MCC_FAITH_LOOK = 120;                // residents in one of them
const MCC_FAITH_ROUND = 4 * 3600;          // a round of everybody begins no sooner than this after the last one did
const MCC_FAITH_COUNT = 1800;              // seconds between two counts of heads
const MCC_FAITH_FEEL = 5 * 86400;          // how long something that has happened still draws people one way or the other
const MCC_FAITH_KEEP = 60 * 86400;         // how long small things are remembered. The great ones stay
const MCC_FAITH_FIRST = 3;                 // the faiths numbered up to this are always there, with or without anybody in them
const MCC_FAITH_MOST = 9;                  // and there are never more than this many at once
const MCC_FAITH_MOOD = [21, 10];           // days that somebody is in one frame of mind about a faith, and what that is worth to it at the most, either way
const MCC_FAITH_TURN = 9;                  // how much better another faith has to look before anybody changes
const MCC_FAITH_DOUBT = [30, 1.2, 22];      // with fewer than so many in a hundred who believe nothing, doubt is interesting again, and with more it is ordinary: points for each in a hundred, and the most of it. Without it a city that has once been frightened into believing would never get over it
const MCC_FAITH_HEARSAY = 3;               // what has happened counts for this many times less with whoever holds with something else
const MCC_FAITH_NOTHING = ['sly' => 54, 'cold' => 51, 'proud' => 48, 'hot' => 47, 'nervy' => 40, 'kind' => 40];        // what believing nothing has going for it
const MCC_FAITH_AWAY = 7;                   // what a faith that has not always been there is short of in a city where it has no chapel: they have only heard of it
const MCC_FAITH_KIN = [14, 9];             // whom they married, and who brought them up
/** What can happen, and how it is put when somebody looks back at it. */
const MCC_FAITH_KINDS = ['flood' => 'a flood', 'sick' => 'a sickness', 'cured' => 'the end of a sickness', 'taxed' => 'a hard tax', 'eased' => 'a light tax', 'squeezed' => 'the cut going up', 'spared' => 'the cut coming down',
    'answered' => 'an answered prayer', 'refused' => 'a prayer that was refused', 'sign' => 'a sign', 'silence' => 'a prayer nobody heard', 'good' => 'a good omen', 'bad' => 'a bad omen', 'feast' => 'a feast', 'shame' => 'a disgrace', 'feud' => 'a feud'];

/* ---- words ---- */

function faith_creeds(): array
{
    static $all = null;
    return $all ??= require dirname(__DIR__) . '/faith/creeds.php';
}

/** A number under $n for this seed, the same every time. The last digits of crc32 hardly change from one short seed to the next, and three chapels in a row would open with the same words: this is for picks out of a few. */
function faith_pick(string $seed, int $n): int
{
    return (int)hexdec(substr(md5($seed), 0, 7)) % max(1, $n);
}

/** One of several lines out of engine/faith/$file.php, always the same one for the same $seed, with {names} put in. */
function faith_line(string $file, string $key, string $seed, array $with = []): string
{
    static $files = [];
    $all = ($files[$file] ??= require dirname(__DIR__) . "/faith/{$file}.php")[$key];
    return strtr($all[faith_pick($seed, count($all))], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

/**
 * Something to remember (v4_faith_log). $line: plain text, whole, with names in it as resident_plain() has them; whoever shows it escapes it. $weight: 1 for the faith's own page, 2 when the residents' news may
 * have it, 3 when the city hears. $more: city, faith, chapel, who, other, and `at`, when it was not just now.
 */
function faith_note(string $kind, int $weight, string $line, array $more = []): void
{
    global $db;
    $db->insert('v4_faith_log', ['at' => (int)($more['at'] ?? time()), 'kind' => $kind, 'weight' => $weight, 'line' => substr($line, 0, 255)] + array_map('intval', array_intersect_key($more, array_flip(['city', 'faith', 'chapel', 'who', 'other']))));
    if ($weight >= 3) {
        power_note('city', 'faith', $line, ['weight' => 2, 'city' => $more['city'] ?? 0, 'who' => $more['who'] ?? 0]);
    }
    if ($weight >= 2) {
        resident_news('faith', 0, $line, (int)($more['city'] ?? 0), $weight);
    }
}

/* ---- the faiths ---- */

/** Those there are: id => row, the greatest first. One query, kept for the request. */
function faiths(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = [];
        foreach ($db->all('SELECT * FROM `v4_faiths` WHERE `ended` = 0 ORDER BY `souls` DESC, `id`') as $f) {
            foreach (['id', 'parent', 'prophet', 'souls', 'was', 'strain', 'began', 'ended'] as $k) {
                $f[$k] = (int)$f[$k];
            }
            if (isset(faith_creeds()[$f['creed']])) {
                $kept[$f['id']] = $f;
            }
        }
    }
    return $kept;
}

/** Chapels that are open: id => row with whole numbers. One query, kept for the request. */
function faith_chapels(bool $fresh = false): array
{
    global $db;
    static $kept = null;
    if ($kept === null || $fresh) {
        $kept = array_column(array_map(faith_ints(...), $db->all('SELECT * FROM `v4_chapels` WHERE `ended` = 0 ORDER BY `city`, `id`')), null, 'id');
    }
    return $kept;
}

function faith_ints(array $row): array
{
    foreach ($row as $k => $v) {
        $row[$k] = in_array($k, ['name', 'goes', 'theme', 'foe_why', 'line', 'kind', 'said', 'mark', 'username', 'trade', 'temper', 'creed', 'colour'], true) ? (string)$v : (int)$v;
    }
    return $row;
}

/** A new one. Returns its number, or 0 when the name is taken or there are enough. In the caller's transaction. */
function faith_new(string $name, string $creed, string $line, string $colour, int $parent = 0, int $prophet = 0): int
{
    global $db;
    if (!isset(faith_creeds()[$creed]) || $name === '' || count(faiths(true)) >= MCC_FAITH_MOST || $db->value('SELECT 1 FROM `v4_faiths` WHERE `name` = ? LIMIT 1', [$name]) !== null) {
        return 0;
    }
    $id = $db->insert('v4_faiths', ['name' => substr($name, 0, 40), 'creed' => $creed, 'line' => substr($line, 0, 190), 'colour' => $colour, 'parent' => $parent, 'prophet' => $prophet, 'began' => time()]);
    faiths(true);
    return (int)$id;
}

/* ---- ballots ---- */

/** The elections that somebody may be standing in now: next week's, and the one called for today if there is one. As SQL, for IN (). */
function faith_ballots(int $now): string
{
    $snap = hall_snap(0, $now)['key'] ?? null;
    return "'" . hall_next_week($now) . "'" . ($snap !== null ? ", '{$snap}'" : '');
}

/** SQL for whether somebody is on a ballot with a player, or with a resident whom a player stands behind (Kingmaker.php). Clout is worth votes, so nothing here gives them any. $who: the column with their number. */
function faith_against_sql(string $who, int $now): string
{
    return 'EXISTS (SELECT 1 FROM `v4_hall_candidates` AS `bm` INNER JOIN `v4_hall_candidates` AS `bo` ON `bo`.`week` = `bm`.`week` AND `bo`.`city` = `bm`.`city` AND `bo`.`userid` <> `bm`.`userid` LEFT JOIN `v4_residents` AS `br` ON `br`.`userid` = `bo`.`userid`
        WHERE `bm`.`userid` = ' . $who . ' AND `bm`.`week` IN (' . faith_ballots($now) . ') AND (`br`.`userid` IS NULL OR EXISTS (SELECT 1 FROM `v4_king_patrons` AS `bk` WHERE `bk`.`climber` = `bo`.`userid`)))';
}

/* ---- what happens ---- */

/** Something they will all make something of. $mark: what it is the only one of. $city, $faith, $chapel: whom it is felt by, 0 for everybody. $size: percent. Whether it is new. */
function faith_happened(string $mark, string $kind, int $city = 0, int $faith = 0, int $chapel = 0, int $size = 100, ?int $now = null): bool
{
    global $db;
    if (!isset(MCC_FAITH_KINDS[$kind])) {
        throw new InvalidArgumentException("Nothing of that kind happens: {$kind}");
    }
    return $db->exec('INSERT IGNORE INTO `v4_faith_events` (`mark`, `kind`, `at`, `city`, `faith`, `chapel`, `size`) VALUES (?, ?, ?, ?, ?, ?, ?)', [substr($mark, 0, 40), $kind, $now ?? time(), $city, $faith, $chapel, max(1, min(200, $size))]) === 1;
}

/** What has happened lately, oldest first. */
function faith_lately(int $now): array
{
    global $db;
    // the newest of them, when somebody has been busy at the tray: a flood must not wait behind last week's debts
    return array_reverse(array_map(faith_ints(...), $db->all('SELECT * FROM `v4_faith_events` WHERE `at` > ? ORDER BY `at` DESC, `id` DESC LIMIT 400', [$now - MCC_FAITH_FEEL])));
}

/** What the world has been doing since somebody last asked: the water, a sickness, the taxes, and the old man's cut. */
function faith_world(int $now): void
{
    global $db;
    foreach ($db->all("SELECT `id`, `kind`, `city`, `strength`, `began`, `ended` FROM `v4_strings` WHERE `kind` IN ('flood', 'sick') AND (`ended` = 0 OR `ended` > ?)", [$now - 86400]) as $s) {
        $kind = (string)$s['kind'];
        (int)$s['began'] > $now - 7 * 86400 && faith_happened("string/{$s['id']}", $kind, (int)$s['city'], 0, 0, $kind === 'sick' ? 60 * (int)$s['strength'] : 200, $now);
        $kind === 'sick' && (int)$s['ended'] > 0 && faith_happened("string/{$s['id']}/over", 'cured', (int)$s['city'], now: $now);
    }
    $day = date('Y-m-d', $now);
    foreach (hall_state() as $city => $c) {
        if ($c['don'] > 0 && $c['tax'] >= 6 || $c['don'] > 0 && $c['tax'] <= 1) {
            faith_happened("tax/{$day}/{$city}", $c['tax'] >= 6 ? 'taxed' : 'eased', $city, 0, 0, 60, $now);      // once a day for as long as it lasts: it mounts up
        }
    }
    $rate = harrow_rate($now);
    if ($rate > MCC_HARROW_FAIR + 2 || $rate < MCC_HARROW_FAIR - 2) {
        faith_happened("cut/{$day}", $rate > MCC_HARROW_FAIR ? 'squeezed' : 'spared', 0, 0, 0, min(80, 5 * abs($rate - MCC_HARROW_FAIR)), $now);
    }
    $db->exec('DELETE FROM `v4_faith_events` WHERE `at` < ?', [$now - 2 * MCC_FAITH_FEEL]);
    $db->exec('DELETE FROM `v4_faith_log` WHERE `weight` IN (1, 2) AND `at` < ? LIMIT 500', [$now - MCC_FAITH_KEEP]);
}

/** What one creed makes of these, for somebody of this city, faith and chapel. $since: only what they have not felt yet. */
function faith_felt(array $events, string $creed, int $city, int $faith, int $chapel, int $since = 0): int
{
    $feels = faith_creeds()[$creed]['feels'];
    $n = 0.0;
    foreach ($events as $e) {
        if ($e['at'] > $since && ($e['city'] === 0 || $e['city'] === $city) && ($e['faith'] === 0 || $e['faith'] === $faith) && ($e['chapel'] === 0 || $e['chapel'] === $chapel)) {
            $n += ($feels[$e['kind']] ?? 0) * $e['size'] / 100;
        }
    }
    return (int)round(max(-40, min(40, $n)));
}

/* ---- who believes what ---- */

/** How well a creed suits somebody, by trade and temper. */
function faith_suits(string $creed, string $trade, string $temper): int
{
    $c = faith_creeds()[$creed];
    return ($c['trades'][$trade] ?? 0) + ($c['tempers'][$temper] ?? 0);
}

/**
 * What somebody makes of every faith: [faith => points], and 0 => what nothing has going for it. $r: userid, trade, temper, faith, lean, and with, brought (the faith of whom they married, and of who brought them up).
 * $pull: [faith => what has happened lately is worth to it, here]. $warm: [faith => how full of itself its chapel here is]. $day: which day it is, for the mood they are in, which turns
 * once in MCC_FAITH_MOOD days, and not for everybody on the same one. No query.
 */
function faith_scores(array $r, array $faiths, array $pull, array $warm, int $doubt = 0, int $day = 0): array
{
    [$long, $deep] = MCC_FAITH_MOOD;
    $mood = intdiv($day + $r['userid'] % $long, $long);
    $out = [0 => $doubt + (MCC_FAITH_NOTHING[$r['temper']] ?? 53) + crc32("nothing/{$r['userid']}") % 25 - 12 + ($r['faith'] === 0 ? -intdiv($r['lean'], 2) : 0)];
    foreach ($faiths as $f) {
        $id = $f['id'];
        $out[$id] = 40 + faith_suits($f['creed'], $r['trade'], $r['temper']) + crc32("faith/{$id}/{$r['userid']}") % 25 - 12 + ($day > 0 ? crc32("mood/{$id}/{$r['userid']}/{$mood}") % (2 * $deep + 1) - $deep : 0)
            + ($r['with'] === $id ? MCC_FAITH_KIN[0] : 0) + ($r['brought'] === $id ? MCC_FAITH_KIN[1] : 0)
            + ($r['faith'] === $id ? $r['lean'] : intdiv($pull[$id] ?? 0, MCC_FAITH_HEARSAY)) + (isset($warm[$id]) ? intdiv($warm[$id], 10) : ($id > MCC_FAITH_FIRST ? -MCC_FAITH_AWAY : 0));
    }
    return $out;
}

/** What it does for nothing that few believe in it, or many. $none: how many do. */
function faith_doubt(array $faiths, int $none): int
{
    [$usual, $each, $most] = MCC_FAITH_DOUBT;
    $all = $none + array_sum(array_column($faiths, 'souls'));
    return $all < 1 ? 0 : (int)round(max(-$most, min($most, ($usual - 100 * $none / $all) * $each)));
}

/** What they come to believe, from those: [faith, how firmly]. Whoever has one keeps it until another looks a good deal better. */
function faith_choice(array $scores, int $has): array
{
    [$best, $most] = [$has, $scores[$has] ?? -1000];
    foreach ($scores as $id => $n) {
        $n -= $id === $has || !isset($scores[$has]) ? 0 : MCC_FAITH_TURN;
        [$best, $most] = $n > $most ? [$id, $n] : [$best, $most];
    }
    return [$best, $best === 0 ? 0 : max(5, min(100, $scores[$best]))];
}

/** The next residents of the round. $m['faith'] is how far it has got. How many it saw. */
function faith_look(array &$m, int $now, int $n = MCC_FAITH_LOOK): int
{
    global $db;
    $rows = $db->all('SELECT STRAIGHT_JOIN `r`.`userid`, `r`.`trade`, `r`.`temper`, `r`.`home`, `b`.`faith`, `b`.`chapel`, `b`.`belief`, `b`.`lean`, `b`.`since`, `b`.`seen`, COALESCE(`w`.`faith`, 0) AS `with`, COALESCE(`p`.`faith`, 0) AS `brought`
        FROM `v4_residents` AS `r` LEFT JOIN `v4_believers` AS `b` ON `b`.`userid` = `r`.`userid` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid`
        LEFT JOIN `v4_believers` AS `w` ON `w`.`userid` = `l`.`spouse` AND `l`.`spouse` > 0 LEFT JOIN `v4_believers` AS `p` ON `p`.`userid` = `l`.`parent` AND `l`.`parent` > 0
        WHERE `r`.`userid` > ? AND `r`.`state` = 1 ORDER BY `r`.`userid` LIMIT ' . $n, [(int)($m['faith']['at'] ?? 0)]);
    if (!$rows) {
        $m['faith']['at'] = 0;
        $m['faith']['rest'] = max($now + 600, (int)($m['faith']['from'] ?? 0) + MCC_FAITH_ROUND);
        return 0;
    }
    if (($m['faith']['at'] ?? 0) === 0) {
        $m['faith']['from'] = $now;
    }
    $faiths = faiths(true);
    $chapels = faith_chapels(true);
    $events = faith_lately($now);
    $here = $warm = $held = [];
    foreach ($chapels as $c) {
        $here[$c['city']][$c['faith']] = $c['id'];
        $warm[$c['city']][$c['faith']] = $c['fervour'];
        $held[$c['preacher']] = $c['faith'];                             // whoever preaches it does not change their mind on a Tuesday
    }
    foreach ($faiths as $f) {
        $f['prophet'] > 0 && $held[$f['prophet']] = $f['id'];
    }
    $doubt = faith_doubt($faiths, (int)($m['faith']['none'] ?? 0));
    $pulls = [];
    $set = [];
    $found = null;
    foreach ($rows as $r) {
        $new = $r['faith'] === null;
        $r = faith_ints($r);
        $city = $r['home'];
        if ($r['faith'] > 0 && !isset($faiths[$r['faith']])) {           // it has gone from under them
            [$r['faith'], $r['lean']] = [0, 0];
        }
        $creed = $faiths[$r['faith']]['creed'] ?? '';
        $felt = $new ? 0 : ($creed !== '' ? faith_felt($events, $creed, $city, $r['faith'], $r['chapel'], $r['seen']) : intdiv(max(array_map(fn (array $f): int => faith_felt($events, $f['creed'], $city, 0, 0, $r['seen']), $faiths) ?: [0]), 2));
        $r['lean'] = max(-40, min(40, $r['lean'] - (int)round($r['lean'] / 5) + $felt));
        $pulls[$city] ??= array_map(fn (array $f): int => faith_felt($events, $f['creed'], $city, 0, 0), $faiths);
        [$faith, $belief] = isset($held[$r['userid']]) && isset($faiths[$held[$r['userid']]]) ? [$held[$r['userid']], 95] : faith_choice(faith_scores($r, $faiths, $pulls[$city], $warm[$city] ?? [], $doubt, intdiv($now, 86400)), $r['faith']);
        $turned = $new || $faith !== $r['faith'];
        $chapel = $here[$city][$faith] ?? 0;
        if ($faith > 0 && $chapel === 0 && $found === null && $belief >= MCC_CHAPEL_FOUNDER[0] && resident_drive($r['userid']) >= MCC_CHAPEL_FOUNDER[1]) {
            $found = [$faith, $city, $r['userid']];
        }
        $set[] = "({$r['userid']}, {$faith}, {$chapel}, {$belief}, " . ($turned ? 0 : $r['lean']) . ', ' . ($turned ? $now : $r['since']) . ", {$now})";
    }
    $db->exec('INSERT INTO `v4_believers` (`userid`, `faith`, `chapel`, `belief`, `lean`, `since`, `seen`) VALUES ' . implode(', ', $set) . ' ON DUPLICATE KEY UPDATE `faith` = VALUES(`faith`), `chapel` = VALUES(`chapel`), `belief` = VALUES(`belief`), `lean` = VALUES(`lean`), `since` = VALUES(`since`), `seen` = VALUES(`seen`)');
    $m['faith']['at'] = (int)end($rows)['userid'];
    if ($found !== null) {
        faith_chapel_wanted(...$found);
    }
    return count($rows);
}

/** One of them is moved by something of their own: their belief at once, and their lean until it wears off. */
function faith_move(int $id, int $by): void
{
    global $db;
    $db->exec('UPDATE `v4_believers` SET `lean` = LEAST(40, GREATEST(-40, `lean` + ?)), `belief` = LEAST(100, GREATEST(0, CAST(`belief` AS SIGNED) + ?)) WHERE `userid` = ? AND `faith` > 0', [$by, $by, $id]);
}

/** What one resident holds with: [faith, chapel, belief, since], or null when nobody has asked them yet. */
function faith_of(int $id): ?array
{
    global $db;
    $b = $db->row('SELECT `faith`, `chapel`, `belief`, `since` FROM `v4_believers` WHERE `userid` = ?', [$id]);
    return $b === null ? null : array_map('intval', $b);
}

/** Heads are counted: a faith's, a chapel's, and once a day what they were. A faith nobody has held with for a week is over, unless it has always been there. */
function faith_count(array &$m, int $now): void
{
    global $db;
    $souls = array_map('intval', array_column($db->all('SELECT `faith`, COUNT(*) AS `n` FROM `v4_believers` GROUP BY `faith`'), 'n', 'faith'));
    $pews = array_map('intval', array_column($db->all('SELECT `chapel`, COUNT(*) AS `n` FROM `v4_believers` WHERE `chapel` > 0 GROUP BY `chapel`'), 'n', 'chapel'));
    $day = ($m['faith']['day'] ?? '') !== date('Y-m-d', $now);
    foreach (faiths(true) as $f) {
        $n = $souls[$f['id']] ?? 0;
        if ($n !== $f['souls'] || $day) {
            $db->exec('UPDATE `v4_faiths` SET `souls` = ?' . ($day ? ', `was` = `souls`' : '') . ' WHERE `id` = ?', [$n, $f['id']]);
        }
        if ($n === 0 && $f['id'] > MCC_FAITH_FIRST && $f['began'] < $now - 7 * 86400 && $db->exec('UPDATE `v4_faiths` SET `ended` = ? WHERE `id` = ? AND `ended` = 0', [$now, $f['id']]) === 1) {
            faith_note('over', 2, "Nobody holds with {$f['name']} any more. The hymn sheets have gone to the chip shop.", ['faith' => $f['id']]);
        }
    }
    foreach (faith_chapels(true) as $c) {
        ($pews[$c['id']] ?? 0) !== $c['souls'] && $db->exec('UPDATE `v4_chapels` SET `souls` = ? WHERE `id` = ?', [$pews[$c['id']] ?? 0, $c['id']]);
    }
    $m['faith']['none'] = $souls[0] ?? 0;
    $m['faith']['day'] = date('Y-m-d', $now);
    faiths(true);
    faith_chapels(true);
}

/* ---- the step ---- */

/** Whether there is anything to do: one cheap question at the most. */
function faith_due(array $m, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $f = $m['faith'] ?? [];
    return ($f['rest'] ?? 0) <= $now || ($f['world'] ?? 0) <= $now - 3600 || ($f['count'] ?? 0) <= $now - MCC_FAITH_COUNT || $db->value('SELECT 1 FROM `v4_chapels` WHERE `ended` = 0 AND `next` <= ? LIMIT 1', [$now]) !== null;
}

/** One small thing, whichever is the most pressing. Returns which, for tests. */
function faith_step(array &$m, ?int $now = null): string
{
    global $db;
    $now ??= time();
    $m['faith'] = is_array($m['faith'] ?? null) ? $m['faith'] : [];
    if (($m['faith']['world'] ?? 0) <= $now - 3600) {
        $m['faith']['world'] = $now;
        faith_world($now);
        return 'world';
    }
    if (($m['faith']['count'] ?? 0) <= $now - MCC_FAITH_COUNT) {
        $m['faith']['count'] = $now;
        faith_count($m, $now);
        return 'count';
    }
    // chapels and people take turns, so that a hundred chapels do not keep everybody waiting
    $m['faith']['odd'] = 1 - (int)($m['faith']['odd'] ?? 0);
    $rests = ($m['faith']['rest'] ?? 0) > $now;
    if ($rests || $m['faith']['odd'] === 1) {
        $id = (int)$db->value('SELECT `id` FROM `v4_chapels` WHERE `ended` = 0 AND `next` <= ? ORDER BY `next` LIMIT 1', [$now], 0);
        if ($id > 0) {
            faith_chapel_turn($id, $now);
            return 'chapel';
        }
    }
    if ($rests) {
        return '';
    }
    faith_look($m, $now);
    return 'look';
}

resident_house_step('faith', MCC_FAITH_EVERY, function (array &$m): void {
    faith_step($m);
}, fn (array $m): bool => faith_due($m));

resident_on_depart(function (int $id): void {
    global $db;
    faith_chapel_left($id);
    $db->exec('DELETE FROM `v4_believers` WHERE `userid` = ?', [$id]);
    $db->exec('UPDATE `v4_faiths` SET `prophet` = 0 WHERE `prophet` = ?', [$id]);
    $db->exec('DELETE FROM `v4_prayers` WHERE `userid` = ? AND `state` = 0', [$id]);
});
