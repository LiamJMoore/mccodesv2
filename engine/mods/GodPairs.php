<?php
declare(strict_types=1);

/**
 * LMCodes: The Hand (God.php), two of them at a time. 'match' brings two residents together, 'against' sets two against each other.
 *
 * TOGETHER. Who marries, and whom they look at, is settled for good by who they are (life_marries(), life_likes()), and nothing here changes it. Two who could marry walk out: one evening tonight and more after it, as
 * far apart as everybody's are, and a wedding by life_wed(). Or it comes to nothing, because of a feud, a war, or their tempers (god_pair_sour()). Two who never could are made friends of: no rival, no feud, and
 * each has the other to call when there is a cell or a hospital bed. god_pair_way() says which of the two it will be, and the plan says it before anything is done.
 *
 * AGAINST. A feud as two of them come to have one by fighting (ResidentTies.php), without the fights first. They have those after: with each other and nobody else, by the rules every fight has. It ends as every feud
 * does, by one of them being clearly ahead, or by the two making it up if they are the sort. If it has not when the story is over, it stays: it is theirs.
 *
 * A step holds both of them, the lower number first (god_pair_two()). It does one thing.
 */
const MCC_GOD_PAIR_DAYS = ['match' => 9, 'mates' => 5, 'against' => 7];
const MCC_GOD_PAIR_AFTER = 3;              // days a story goes on after a wedding, and the most it goes on for when nothing will come of it any more
const MCC_GOD_PAIR_SOUR = 2;               // an evening goes wrong at one part in this of what it does for the married (MCC_LIFE_QUARREL)
const MCC_GOD_PAIR_CLOUT = [3, 2];         // for having a friend, each; and for each time one of them was some use to the other
const MCC_GOD_PAIR_WARD = 40;              // minutes of hospital, from which a friend sees to it
const MCC_GOD_FOE_REST = 9 * 3600;         // between two fights that were helped along
const MCC_GOD_FOE_SOFT = [2 * 86400, ['kind', 'nervy']];       // two of these tempers make it up after so long
const MCC_GOD_FOE_BLOWS = 2;               // fights, and it is a matter for their families and their gangs
const MCC_GOD_FOE_FRESH = 4;               // a score further apart than this is wiped: the next fight or the one after would settle it
const MCC_GOD_FOE_CLOUT = [4, -2];         // for having settled it, and for having it settled

/* ---- the two of them ---- */

/** Both of them as they are now, and held: [id => row of `users` with what is needed of their life, and `arrives` if they are on a train]. Whoever has left the city is not there. Whoever has arrived gets off. */
function god_pair_two(int $a, int $b, int $now): array
{
    global $db;
    $get = fn (): array => array_column($db->all('SELECT `u`.*, `r`.`temper`, `r`.`rival`, `r`.`home`, `l`.`last`, `l`.`sweet`, `l`.`spouse`, `l`.`warmth`, `l`.`met`, `l`.`house`, (SELECT `t`.`arrives` FROM `v3_travel` AS `t` WHERE `t`.`userid` = `u`.`userid`) AS `arrives`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `u`.`userid` IN (?, ?) AND `u`.`user_level` = 0 ORDER BY `u`.`userid` FOR UPDATE', [$a, $b]), null, 'userid');
    $two = $get();
    $off = array_filter($two, fn (array $u): bool => $u['arrives'] !== null && (int)$u['arrives'] <= $now);
    foreach ($off as $u) {
        resident_as($u, fn (): ?int => travel_arrive((int)$u['userid'], $now));
    }
    return $off ? $get() : $two;
}

/** What life_could() asks of both: [id => row]. Read, and made up from their name for somebody who has no row yet. */
function god_pair_lives(array $x, bool $lock = false): array
{
    global $db;
    $all = array_column($db->all('SELECT * FROM `v4_lives` WHERE `userid` IN (?, ?) ORDER BY `userid`' . ($lock ? ' FOR UPDATE' : ''), [$x['id'], $x['other']]), null, 'userid');
    $out = [];
    foreach ([[$x['id'], $x['u']], [$x['other'], $x['ou']]] as [$id, $u]) {
        $out[$id] = ($all[$id] ?? ['userid' => $id, 'last' => life_last((string)$u['username']), 'sweet' => 0, 'spouse' => 0, 'warmth' => 0, 'met' => 0, 'house' => 0, 'gone' => 0]) + ['gender' => $u['gender']];
    }
    return $out;
}

function god_pair_name(array $u): string
{
    return resident_plain((string)$u['username']);
}

/** What would come of bringing these two together: ['wed' or 'mates', why it is only 'mates', what they have against each other: 'feud', 'war' or '']. Nobody asks it of the married. */
function god_pair_way(array $x, array $lives): array
{
    [$p, $q] = [$lives[$x['id']], $lives[$x['other']]];
    [$a, $b] = [god_pair_name($x['u']), god_pair_name($x['ou'])];
    $bad = life_quarrel($x['id'], $x['other']);
    if (life_could($p, $q)) {
        return $bad === 'war' ? ['mates', "Their gangs are at war, and no courting outlasts that. {$a} and {$b} can be friends.", $bad] : ['wed', '', $bad];
    }
    $not = array_keys(array_filter([$a => !life_marries($x['id']), $b => !life_marries($x['other'])]));
    return ['mates', match (true) {
        count($not) === 2 => "Neither {$a} nor {$b} is the marrying kind, and that is for good.",
        count($not) === 1 => "{$not[0]} is not the marrying kind, and that is for good.",
        $p['last'] === $q['last'] => 'They have the same name, and nobody here marries their own.',
        (int)$p['house'] > 0 && (int)$p['house'] === (int)$q['house'] => 'They are of one house, and nobody here marries their own.',
        default => 'They do not look at each other that way, and that is for good.',
    } . ' They can be friends.', $bad];
}

/** Why there can be no story between these two because of one that is on, or null. $either: nor if one of them is in such a story with somebody else. */
function god_pair_taken(array $x, bool $either): ?string
{
    global $db;
    foreach ($db->all("SELECT `power`, `who`, `other` FROM `v4_god_acts` WHERE `ended` = 0 AND `power` IN ('match', 'against')") as $s) {
        $in = count(array_intersect([$x['id'], $x['other']], [(int)$s['who'], (int)$s['other']]));
        if ($in === 2) {
            return 'There is a story on between these two already.';
        }
        if ($either && $in === 1 && $s['power'] === 'match') {
            return 'One of them is being brought together with somebody else already. One at a time.';
        }
    }
    return null;
}

/**
 * Whether bad blood between these two could come to a war with a player in it. A gang of residents goes to war with the one its president cannot stand, or whose house his is not speaking to (resident_gang_feud()): so when each
 * side has a gang that one of the two leads, or one of their house, there must be no player in any of those, nor among those they would call (god_war_players()).
 * Two who are married to each other may part over it, and then the houses their wedding made family are not speaking (great_parting()): it is asked of those as well. Two queries, and a few more when both sides have a gang or a house.
 */
function god_war_risk(int $a, int $b, bool $lock = false): bool
{
    global $db;
    $led = [$a => [], $b => []];
    foreach ($db->all('SELECT `two`.`id`, `g`.`gangID` FROM (SELECT ? AS `id` UNION ALL SELECT ?) AS `two` LEFT JOIN `v4_lives` AS `m` ON `m`.`userid` = `two`.`id` INNER JOIN `v4_resident_gangs` AS `x` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `g`.`gangPRESIDENT`
        WHERE `g`.`gangPRESIDENT` = `two`.`id` OR (`m`.`house` > 0 AND `l`.`house` = `m`.`house`)', [$a, $b]) as $g) {
        $led[(int)$g['id']][] = (int)$g['gangID'];
    }
    $all = array_unique([...$led[$a], ...$led[$b]]);
    if ($led[$a] && $led[$b] && count($all) > 1 && god_war_players($all, $lock)) {
        return true;
    }
    $kin = $db->row("SELECT `a`, `b` FROM `v4_great_ties` WHERE `kind` = 'kin' AND ((`x` = ? AND `y` = ?) OR (`x` = ? AND `y` = ?)) LIMIT 1", [$a, $b, $b, $a]);
    if ($kin === null) {
        return false;
    }
    $ours = [...god_led_by($a, (int)$kin['a']), ...god_led_by($b, (int)$kin['b'])];      // each goes home again, with whatever they lead, to the feuds of that house as well
    $all = array_unique([...$ours, ...god_led_against((int)$kin['a']), ...god_led_against((int)$kin['b'])]);
    return $ours && count($all) > 1 && god_war_players($all, $lock);
}

/** The gangs this one leads, or somebody of this house. */
function god_led_by(int $id, int $house): array
{
    global $db;
    return array_map(intval(...), array_column($db->all('SELECT `g`.`gangID` FROM `gangs` AS `g` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangPRESIDENT` > 0 AND (`g`.`gangPRESIDENT` = ? OR (`l`.`house` > 0 AND `l`.`house` = ?))', [$id, $house]), 'gangID'));
}

/** The gangs led by somebody of a house that this one is not speaking to; with $id, also of a house with somebody in it whom they have a feud with, which their own takes up sooner or later (great_fall_out()). Not those of $but. */
function god_led_against(int $house, int $id = 0, int $but = 0): array
{
    global $db;
    return array_map(intval(...), array_column($db->all("SELECT `g`.`gangID` FROM (SELECT IF(`t`.`a` = ?, `t`.`b`, `t`.`a`) AS `house` FROM `v4_great_ties` AS `t` WHERE `t`.`kind` = 'feud' AND ? > 0 AND (`t`.`a` = ? OR `t`.`b` = ?)
            UNION SELECT `o`.`house` FROM `v4_resident_ties` AS `s` INNER JOIN `v4_lives` AS `o` ON `o`.`userid` = IF(`s`.`a` = ?, `s`.`b`, `s`.`a`) WHERE `s`.`kind` = 'feud' AND (`s`.`a` = ? OR `s`.`b` = ?)) AS `f`
        INNER JOIN `v4_lives` AS `l` ON `l`.`house` = `f`.`house` INNER JOIN `gangs` AS `g` ON `g`.`gangPRESIDENT` = `l`.`userid` WHERE `f`.`house` > 0 AND `f`.`house` <> ?", [$house, $house, $house, $house, $id, $id, $id, $but]), 'gangID'));
}

/**
 * Why these two are not to be married, or null. Whoever marries into a house, and in the end the house they came from, is not speaking to those it is not speaking to (great_wedding()), and a gang goes to war with those first
 * (resident_gang_feud()): no player is to be in reach of that. And a family votes for its own (great_sides()): nobody of either is to stand against a player. A feud between their own two houses ends with it, and does not count.
 * $of: the houses they are of, where that is known. Nothing is asked for two without a family, five queries nearly always, and seventeen at most.
 */
function god_wed_no(int $a, int $b, bool $lock = false, ?array $of = null): ?string
{
    global $db;
    $of ??= array_map(intval(...), array_column($db->all('SELECT `userid`, `house` FROM `v4_lives` WHERE `userid` IN (?, ?)', [$a, $b]), 'house', 'userid')) + [$a => 0, $b => 0];
    if ($of[$a] === $of[$b]) {
        return null;                                                     // of no house, or of one, and those do not marry
    }
    $stand = array_column($db->all('SELECT `c`.`userid` FROM `v4_hall_candidates` AS `c` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `c`.`userid` WHERE `c`.`settled` = 0 AND (`c`.`userid` IN (?, ?) OR (`l`.`house` > 0 AND `l`.`house` IN (?, ?)))', [$a, $b, $of[$a], $of[$b]]), 'userid');
    if ($stand && god_stands_against($stand)) {
        return 'One of them, or somebody of their family, is on a ballot against a player, and a family votes for its own. Not until it is counted.';
    }
    foreach ([[$a, $b], [$b, $a]] as [$x, $y]) {
        if (($ours = god_led_by($x, $of[$x])) && ($foes = god_led_against($of[$y], $y, $of[$x])) && god_war_players([...$ours, ...$foes], $lock)) {
            return 'One of them, or somebody of their family, has a gang, and would marry into a feud with another that a player is in or would be called to. It could come to a war.';
        }
    }
    return null;
}

/** How likely an evening of theirs is to go wrong, in a hundred. */
function god_pair_odds(string $one, string $two): int
{
    return intdiv((MCC_LIFE_QUARREL[$one] ?? 30) + (MCC_LIFE_QUARREL[$two] ?? 30), 2 * MCC_GOD_PAIR_SOUR);
}

/** Whether this evening of this story does go wrong. The same answer whenever it is asked. */
function god_pair_sour(int $act, int $evening, string $one, string $two): bool
{
    return crc32("evening {$act}/{$evening}") % 100 < god_pair_odds($one, $two);
}

/** Two of them have nothing against each other any more. When it was a feud the city hears of it, as something $a did. */
function god_pair_peace(array $a, array $b, bool $feud, string $seed): void
{
    global $db;
    [$i, $j] = [(int)$a['userid'], (int)$b['userid']];
    $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$i, $j, $i, $j]);
    if ($feud) {
        $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($i, $j), max($i, $j)]);
        resident_news('feud', $i, god_line('pairs', 'pub_peace', $seed, ['b' => $b['username']]), (int)$a['location'], 2, $j);
        life_note($j, 'feud', 'made it up with ' . god_pair_name($a), $i);
    }
}

/**
 * Whether they can meet: ['here', 0]; or what is in the way, and whose fault that is: 'road', 'bed', 'cell'. In two cities, one of them buys a ticket, as any resident would and out of their own pocket: ['off', who]. ['far', 0]
 * when neither can: a player is on them, or counts on finding them where they are. $first: who goes, if it is up to them.
 */
function god_pair_meet(array $two, int $first, int $now): array
{
    foreach ($two as $id => $u) {
        if ($u['arrives'] !== null || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0) {
            return [$u['arrives'] !== null ? 'road' : ((int)$u['jail'] > 0 ? 'cell' : 'bed'), $id];
        }
    }
    $ids = array_keys($two);
    if ((int)$two[$ids[0]]['location'] === (int)$two[$ids[1]]['location']) {
        return ['here', 0];
    }
    $can = array_diff_key(string_free($ids), string_busy($ids));
    foreach ($first === $ids[0] ? $ids : array_reverse($ids) as $go) {
        $to = (int)$two[$go === $ids[0] ? $ids[1] : $ids[0]]['location'];
        if (isset($can[$go]) && resident_as($two[$go], fn (): ?string => travel_start($go, $to, $now)) === null) {
            return ['off', $go];
        }
    }
    return ['far', 0];
}

/** Something is in the way: said once, and when to look again. $kind: '' or 'foes_', which lines. */
function god_pair_wait(array &$a, array $two, string $what, int $who, string $kind, int $now): int
{
    $was = $a['st']['w'] ?? '';
    $a['st']['w'] = "{$what}:{$who}";
    if ($what !== 'road' && $was !== $a['st']['w']) {
        [$x, $y] = [$two[$who ?: $a['who']], $two[$who === $a['other'] ? $a['who'] : $a['other']]];
        god_pair_say($a, 'wait', $kind . $what, $two, $now, ['x' => god_pair_name($x), 'y' => god_pair_name($y), 'there' => text_from_html(city_name((int)$y['location']))]);
    }
    return match ($what) {
        'road' => max($now, (int)$two[$who]['arrives']) + random_int(600, 3600),
        'off' => $now + random_int(3600, 7200),
        'bed', 'cell' => $now + max(3600, min(43200, 60 * (int)$two[$who][$what === 'bed' ? 'hospital' : 'jail'])) + random_int(600, 3600),
        default => $now + random_int(...MCC_GOD_PAUSE),
    };
}

/** What nearly every line has in it: {a}, {b}, {ta}, {tb} and {city}. */
function god_pair_with(array $a, array $two): array
{
    $temper = fn (array $u): string => lcfirst((string)(resident_words()['tempers'][$u['temper']][0] ?? 'as they are'));
    [$x, $y] = [$two[$a['who']], $two[$a['other']]];
    return ['a' => god_pair_name($x), 'b' => god_pair_name($y), 'ta' => $temper($x), 'tb' => $temper($y), 'city' => text_from_html(city_name((int)$x['location']))];
}

/** A line of the story. The ways there are to say it come one after the other, so that a long story does not repeat itself. */
function god_pair_say(array &$a, string $kind, string $key, array $two, int $now, array $with = []): void
{
    $all = god_words('pairs')[$key];
    $n = $a['st']['t'][$key] = ($a['st']['t'][$key] ?? -1) + 1;
    $with += god_pair_with($a, $two);
    god_beat($a['id'], $kind, ucfirst(strtr($all[(crc32("{$a['id']}/{$key}") + $n) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)))), $a['other'], $now);
}

/** There is nothing more to come: the story stays up for a little, for what others make of it, and ends. Returns 0. */
function god_pair_done(array &$a, int $now): int
{
    $a['st']['p'] = 'done';
    $a['ends'] = min($a['ends'], $now + 86400);
    return 0;
}

/** The other one has gone. */
function god_pair_lost(array &$a, int $now): int
{
    god_beat($a['id'], 'end', god_line('pairs', 'lost', "{$a['id']}", ['b' => $a['st']['b'] ?? 'The other one']), $a['other'], $now);
    return god_pair_done($a, $now);
}

/* ---- together ---- */

function god_match_bar(array $x, bool $lock): ?string
{
    global $db;
    $lives = god_pair_lives($x, $lock);
    foreach ([[$x['id'], $x['u'], $x['other']], [$x['other'], $x['ou'], $x['id']]] as [$id, $u, $them]) {
        if ((int)$lives[$id]['spouse'] > 0) {
            return (int)$lives[$id]['spouse'] === $them ? 'They are married to each other. There is nothing left to bring together.' : god_pair_name($u) . ' is married, and not to be got out of it by this.';
        }
    }
    if (($why = god_pair_taken($x, true)) !== null) {
        return $why;
    }
    if (god_pair_way($x, $lives)[0] === 'wed' && ($why = god_wed_no($x['id'], $x['other'], $lock)) !== null) {
        return $why;
    }
    $friends = (int)$db->value("SELECT COUNT(*) FROM `v4_god_hearts` WHERE ((`who` = ? AND `heart` = ?) OR (`who` = ? AND `heart` = ?)) AND `kind` = 'follow'", [$x['id'], $x['other'], $x['other'], $x['id']], 0);
    if ($friends === 2) {
        [$way, , $bad] = god_pair_way($x, $lives);
        if ($way === 'mates' && $bad !== 'feud') {
            return 'They are friends already, and that is as far as it goes with these two.';
        }
    }
    return null;
}

/** Who each of them is walking out with now, if it is not the other: [id => ['id', 'name', 'from' => whose sweetheart they were, 'by' => who has taken their place]]. */
function god_match_jilted(array $x, array $lives): array
{
    global $db;
    $out = [];
    foreach ([[$x['id'], $x['other']], [$x['other'], $x['id']]] as [$id, $by]) {
        $c = (int)$lives[$id]['sweet'];
        if ($c > 0 && $c !== $by) {
            $out[$c] = ['id' => $c, 'name' => resident_plain((string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$c], 'somebody')), 'from' => $id, 'by' => $by];
        }
    }
    return $out;
}

function god_match_plan(array $x): array
{
    $lives = god_pair_lives($x);
    [$way, $why, $bad] = god_pair_way($x, $lives);
    [$a, $b] = [god_pair_name($x['u']), god_pair_name($x['ou'])];
    $out = [];
    if ($way === 'mates') {
        $out[] = "FRIENDS, and not a couple. {$why}";
    } else {
        $on = (int)$lives[$x['id']]['sweet'] === $x['other'];
        $out[] = $on ? "A COUPLE. {$a} and {$b} are walking out already. It would be helped along, to a wedding if it goes well."
            : "A COUPLE. {$a} and {$b} begin walking out today. It takes " . MCC_LIFE_EVENINGS . ' evenings, and ' . intdiv(MCC_LIFE_MEET, 3600) . ' hours between one and the next, before anybody buys a ring: ' . (int)ceil(MCC_LIFE_EVENINGS * MCC_LIFE_MEET / 86400) . ' days at the least.';
        foreach (god_match_jilted($x, $lives) as $c) {
            $from = $c['from'] === $x['id'] ? $a : $b;
            $out[] = "SOMEBODY IS LEFT FOR THIS: {$from} is walking out with {$c['name']} today, and that ends. {$c['name']} may hold it against whoever takes their place.";
        }
        $out[] = 'About ' . god_pair_odds((string)$x['r']['temper'], (string)$x['or']['temper']) . ' in 100 of their evenings go wrong, going by their tempers. Enough of those, and nothing comes of it.';
        [$h, $o] = [great_get((int)$lives[$x['id']]['house']), great_get((int)$lives[$x['other']]['house'])];
        if ($h !== null && $o !== null) {
            $out[] = (int)$h['head'] === $x['id'] && (int)$o['head'] === $x['other'] ? "Each of them is the head of a house. A wedding can make {$h['name']} and {$o['name']} ONE house, under the greater name, and that cannot be undone." : "A wedding makes the houses of {$h['name']} and {$o['name']} kin, and ends any feud between them.";
        } elseif ($h !== null || $o !== null) {
            $out[] = 'A wedding brings the other one into the House of ' . ($h ?? $o)['name'] . ', if there is room.';
        }
    }
    if ($bad === 'feud') {
        $out[] = 'The feud between them ends today, and the city hears that it has.';
    } elseif ((int)$x['r']['rival'] === $x['other'] || (int)$x['or']['rival'] === $x['id']) {
        $out[] = 'They cannot stand each other as it is. That goes.';
    }
    if ($way === 'mates') {
        $out[] = 'Each gets ' . MCC_GOD_PAIR_CLOUT[0] . ' clout, and a friend who will turn out for them when they are in a cell or a hospital bed.';
    } elseif ((int)$x['u']['location'] !== (int)$x['ou']['location']) {
        $out[] = 'They are in two cities. One of them will take the train, and pay for it.';
    }
    return $out;
}

function god_match_go(array $x, int $act, int $now): array
{
    global $db;
    [$id, $other] = [$x['id'], $x['other']];
    life_of($id);
    life_of($other);
    $lives = god_pair_lives($x, true);
    [$way, , $bad] = god_pair_way($x, $lives);
    [$a, $b] = [god_pair_name($x['u']), god_pair_name($x['ou'])];
    $two = [$id => $x['u'] + $x['r'], $other => $x['ou'] + $x['or']];
    $me = ['id' => $act, 'who' => $id, 'other' => $other];
    god_pair_peace($x['u'], $x['ou'], $bad === 'feud', "{$act}");
    if ($bad === 'feud') {
        god_pair_say($me, 'peace', 'feud_off', $two, $now);
    }
    if ($way === 'mates') {
        foreach ([[$id, $other, $b], [$other, $id, $a]] as [$who, $heart, $name]) {
            $db->run("INSERT INTO `v4_god_hearts` (`who`, `heart`, `kind`, `warmth`, `act`, `at`) VALUES (?, ?, 'follow', 3, ?, ?) ON DUPLICATE KEY UPDATE `kind` = 'follow', `warmth` = GREATEST(`warmth`, 3), `act` = VALUES(`act`), `at` = VALUES(`at`)", [$who, $heart, $act, $now]);
            $bad === 'feud' || life_note($who, 'mates', "made a friend of {$name}", $heart);
            god_clout($who, MCC_GOD_PAIR_CLOUT[0]);
        }
        god_pair_say($me, 'start', 'mates', $two, $now);
        $t = god_foes_score($id, $other);
        return ['title' => "{$a} and {$b}, made friends of", 'said' => "{$a} and {$b} are friends. Ask again when one of them is in trouble.", 'ends' => $now + MCC_GOD_PAIR_DAYS['mates'] * 86400,
            'st' => ['p' => 'mates', 'b' => $b, 'f' => $t === null ? 0 : $t['a'] + $t['b'], 'did' => 0]];
    }
    $on = (int)$lives[$id]['sweet'] === $other && (int)$lives[$other]['sweet'] === $id;
    foreach ($on ? [] : [$id, $other] as $n) {
        (int)$lives[$n]['sweet'] === 0 || life_apart($n);                // neither is married: god_match_bar()
    }
    $left = [];
    foreach ($on ? [] : god_match_jilted($x, $lives) as $c) {
        // whoever is left may take it out on whoever took their place, but not if a player would be the poorer for it
        $sore = god_counted_on([$c['id'], $c['by']], true) === null && !god_war_risk($c['id'], $c['by'], true) && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0 AND `state` = 1', [$c['by'], $c['id']]) === 1;
        god_beat($act, 'jilt', god_line('pairs', 'jilt', "{$act}/{$c['id']}", ['a' => $c['from'] === $id ? $a : $b, 'c' => $c['name']]), $c['id'], $now);
        $sore && god_beat($act, 'jilt', god_line('pairs', 'jilt_sore', "{$act}/{$c['id']}", ['a' => $c['from'] === $id ? $a : $b, 'b' => $c['from'] === $id ? $b : $a, 'c' => $c['name']]), $c['id'], $now);
        $left[] = [$c['id'], $c['name'], $c['from'] === $id ? $a : $b];
    }
    $met = $now;
    if ($on) {
        $met = (int)$lives[$id]['met'];
        god_pair_say($me, 'start', 'out_already', $two, $now);
    } else {
        // the same line an evening of theirs would write (life_evening()): both or neither
        $db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = ? WHERE `userid` IN (?, ?) AND `sweet` = 0 AND `spouse` = 0', [$id, $other, $id, $now, $id, $other]) === 2 || string_no('One of them has just found somebody else.');
        $far = (int)$x['u']['location'] !== (int)$x['ou']['location'];
        god_pair_say($me, 'start', $far ? 'out_far' : 'out', $two, $now, $far ? ['there' => text_from_html(city_name((int)$x['ou']['location']))] : []);
    }
    return ['title' => "{$a} and {$b}, brought together", 'said' => "{$a} and {$b} are walking out. Give it a few days.", 'next' => max($now + 3600, $met + MCC_LIFE_MEET + random_int(600, 7200)),
        'st' => ['p' => 'court', 'b' => $b, 'n' => 1, 'met' => $met, 'j' => $left, 'h' => [(int)$lives[$id]['house'], (int)$lives[$other]['house']]]];
}

function god_match_step(array &$a, int $now): int
{
    $p = $a['st']['p'] ?? 'done';
    if ($p === 'done') {
        return 0;
    }
    $two = god_pair_two($a['who'], $a['other'], $now);
    if (!isset($two[$a['who']], $two[$a['other']])) {
        return isset($two[$a['who']]) ? god_pair_lost($a, $now) : 0;     // the frame sees that $a['who'] has gone
    }
    return ['court' => god_court_step(...), 'wed' => god_wed_step(...), 'mates' => god_mates_step(...)][$p]($a, $two, $now);
}

/** An evening of two who are walking out, or what came of it. */
function god_court_step(array &$a, array $two, int $now): int
{
    global $db;
    [$id, $other] = [$a['who'], $a['other']];
    [$x, $y] = [$two[$id], $two[$other]];
    $st = &$a['st'];
    if ((int)$x['spouse'] === $other) {                                  // they saw to it themselves, in a turn of their own
        return god_match_wed($a, $two, 0, $now);
    }
    foreach ([[$x, $y], [$y, $x]] as [$u, $o]) {
        if ((int)$u['spouse'] > 0) {
            god_pair_say($a, 'end', 'end_other', $two, $now, ['x' => god_pair_name($u), 'y' => god_pair_name($o)]);
            return god_pair_done($a, $now);
        }
    }
    $why = life_quarrel($id, $other);
    if ($why !== '' || (int)$x['sweet'] !== $other || (int)$y['sweet'] !== $id) {
        if ((int)$x['sweet'] === $other || (int)$y['sweet'] === $id) {
            life_apart((int)$x['sweet'] === $other ? $id : $other);
        }
        god_pair_say($a, 'end', 'end_' . ($why ?: 'drift'), $two, $now);
        return god_pair_done($a, $now);
    }
    if ((int)$x['met'] !== $st['met']) {                                 // and an evening nobody helped them to
        $st['met'] = (int)$x['met'];
        god_pair_say($a, 'evening', 'own', $two, $now);
    }
    if ((int)$x['met'] > $now - MCC_LIFE_MEET) {
        return (int)$x['met'] + MCC_LIFE_MEET + random_int(600, 7200);
    }
    [$what, $who] = god_pair_meet($two, $st['n'] % 2 === 1 ? $id : $other, $now);
    if ($what !== 'here') {
        return god_pair_wait($a, $two, $what, $who, '', $now);
    }
    unset($st['w']);
    if (god_wed_no($id, $other, false, [$id => (int)$x['house'], $other => (int)$y['house']]) !== null) {      // a feud or a ballot has come into it since, with a player at the end of that: it is broken off now, or they would marry by themselves
        life_apart($id);
        god_pair_say($a, 'end', 'end_cold', $two, $now);
        return god_pair_done($a, $now);
    }
    if ((int)$x['warmth'] >= MCC_LIFE_EVENINGS) {
        $had = (int)$x['money'];
        if (!resident_as($x, fn (): bool => life_wed($id, $other))) {    // nothing that was not asked already, but life_wed() has the last word
            god_pair_say($a, 'end', 'end_drift', $two, $now);
            return god_pair_done($a, $now);
        }
        return god_match_wed($a, $two, $had - (int)$db->value('SELECT `money` FROM `users` WHERE `userid` = ?', [$id]), $now);
    }
    $st['n']++;
    $st['met'] = $now;
    $sour = god_pair_sour($a['id'], $st['n'], (string)$x['temper'], (string)$y['temper']);
    $warm = (int)$x['warmth'] + ($sour ? -1 : 1);
    if ($warm < 1) {
        life_apart($id);
        god_pair_say($a, 'end', 'end_cold', $two, $now);
        return god_pair_done($a, $now);
    }
    $db->exec('UPDATE `v4_lives` SET `warmth` = ?, `met` = ? WHERE `userid` IN (?, ?)', [$warm, $now, $id, $other]);
    $far = $st['top'] ?? 1;
    god_pair_say($a, 'evening', $sour ? 'evening_bad' : ($warm > $far ? "evening_{$warm}" : 'evening_more'), $two, $now);
    $st['top'] = max($far, $warm);
    return $now + MCC_LIFE_MEET + random_int(600, 7200);
}

/** They are married. $ring: what it cost, or 0 when that is not known. */
function god_match_wed(array &$a, array $two, int $ring, int $now): int
{
    global $db;
    god_pair_say($a, 'wed', $ring > 0 ? 'wed' : 'wed_poor', $two, $now, ['ring' => number_format($ring)]);
    foreach ($db->all('SELECT `l`.`userid`, `l`.`house`, `h`.`name` FROM `v4_lives` AS `l` INNER JOIN `v4_great` AS `h` ON `h`.`id` = `l`.`house` WHERE `l`.`userid` IN (?, ?)', [$a['who'], $a['other']]) as $l) {
        $i = (int)$l['userid'] === $a['who'] ? 0 : 1;
        if ((int)$l['house'] !== ($a['st']['h'][$i] ?? 0)) {
            god_pair_say($a, 'house', 'wed_house', $two, $now, ['x' => god_pair_name($two[(int)$l['userid']]), 'house' => $l['name']]);
        }
    }
    $a['st']['p'] = 'wed';
    $a['ends'] = $now + MCC_GOD_PAIR_AFTER * 86400;
    return $now + 86400 + random_int(0, 6 * 3600);
}

/** A day after the wedding: how they are, and how whoever was left for it is. */
function god_wed_step(array &$a, array $two, int $now): int
{
    global $db;
    if ((int)$two[$a['who']]['spouse'] !== $a['other']) {
        god_pair_say($a, 'end', 'wed_short', $two, $now);
        return god_pair_done($a, $now);
    }
    $warm = (int)$two[$a['who']]['warmth'];
    god_pair_say($a, 'end', 'wed_look', $two, $now, ['warm' => $warm > 3 ? 'It is warmer than it was on the day.' : ($warm < 3 ? 'There has been a word or two since, about the towels.' : 'Nothing has been thrown.')]);
    foreach ($a['st']['j'] ?? [] as [$c, $name, $from]) {
        $l = $db->row('SELECT `l`.`sweet`, `l`.`spouse` FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `l`.`userid` AND `r`.`state` = 1 WHERE `l`.`userid` = ?', [$c]);
        $l === null || god_beat($a['id'], 'jilt', god_line('pairs', (int)$l['sweet'] + (int)$l['spouse'] > 0 ? 'jilted_well' : 'jilted_alone', "{$a['id']}/{$c}", ['c' => $name, 'a' => $from]), $c, $now);
    }
    return god_pair_done($a, $now);
}

/** Two friends: whether one of them is in trouble, and what the other does about it. One thing a time, and each kind once. */
function god_mates_step(array &$a, array $two, int $now): int
{
    global $db;
    [$id, $other] = [$a['who'], $a['other']];
    $st = &$a['st'];
    $t = god_foes_score($id, $other);
    if ($t !== null && $t['kind'] === 'feud') {
        god_pair_say($a, 'end', 'mates_over', $two, $now);
        return god_pair_done($a, $now);
    }
    $since = $t === null ? 0 : $t['a'] + $t['b'];
    if ($since > $st['f'] && !isset($st['fought'])) {
        // a feud is not what they want: whatever has got between them again since is put right
        $st['fought'] = 1;
        god_pair_peace($two[$id], $two[$other], false, '');
        god_pair_say($a, 'fight', 'mates_fought', $two, $now);
        return $now + random_int(...MCC_GOD_PAUSE);
    }
    $useful = function (string $kind, int $x, int $y, array $with = []) use (&$a, &$st, $two, $now): int {
        $st[$kind] = 1;
        $st['did']++;
        god_clout($y, MCC_GOD_PAIR_CLOUT[1]);
        god_pair_say($a, 'mate', "mates_{$kind}", $two, $now, ['x' => god_pair_name($two[$x]), 'y' => god_pair_name($two[$y])] + $with);
        return $now + random_int(...MCC_GOD_PAUSE);
    };
    foreach ([[$id, $other], [$other, $id]] as [$x, $y]) {               // $x is in trouble, and $y is not
        [$u, $o] = [$two[$x], $two[$y]];
        if ((int)$o['jail'] > 0 || (int)$o['hospital'] > 0 || $o['arrives'] !== null || $u['arrives'] !== null) {
            continue;
        }
        if ((int)$u['jail'] > 0 && (int)$u['fedjail'] === 0 && !isset($st['bail'])) {
            $sum = (int)$u['level'] * MCC_BAIL_PER_LEVEL;
            if ((int)$o['money'] >= $sum && resident_as($o, fn (): bool => resident_pay($y, -$sum, 'bail'))) {
                $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `user_level` = 0', [$x]);
                resident_news('jail', $y, "bailed {$u['username']} out of a cell", (int)$o['location'], 1, $x);
                return $useful('bail', $x, $y, ['sum' => number_format($sum)]);
            }
            if (!isset($st['broke'])) {
                $st['broke'] = 1;
                god_pair_say($a, 'mate', 'mates_broke', $two, $now, ['x' => god_pair_name($u), 'y' => god_pair_name($o)]);
                return $now + random_int(...MCC_GOD_PAUSE);
            }
        }
        if ((int)$u['hospital'] >= MCC_GOD_PAIR_WARD && !isset($st['bed']) && $u['location'] === $o['location'] && !resident_held($x) && resident_as($u, fn (): bool => resident_ward($u, resident_settings()['marks']))) {
            return $useful('bed', $x, $y);
        }
        $foe = (int)$u['rival'];
        if ($foe > 0 && $foe !== $y && (int)$o['rival'] === 0 && !isset($st['side']) && $o['temper'] !== 'kind') {
            $st['side'] = 0;                                             // asked once, whatever the answer
            $f = god_one($foe);
            if ($f !== null && ((int)$f['u']['gang'] === 0 || (int)$f['u']['gang'] !== (int)$o['gang']) && god_counted_on([$y, $foe]) === null && !god_war_risk($y, $foe) && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$foe, $y]) === 1) {
                return $useful('side', $x, $y, ['foe' => god_pair_name($f['u'])]);
            }
        }
    }
    if (!isset($st['visit']) && $two[$id]['location'] !== $two[$other]['location']) {
        [$what, $who] = god_pair_meet($two, $other, $now);
        if ($what === 'off') {
            $st['visit'] = 1;
            $to = $who === $id ? $other : $id;
            god_pair_say($a, 'mate', 'mates_visit', $two, $now, ['x' => god_pair_name($two[$who]), 'y' => god_pair_name($two[$to]), 'there' => text_from_html(city_name((int)$two[$to]['location']))]);
            return $now + random_int(...MCC_GOD_PAUSE);
        }
    }
    if ($now - $a['began'] > 86400 && $st['did'] === 0 && !isset($st['quiet'])) {
        $st['quiet'] = 1;
        god_pair_say($a, 'quiet', 'mates_quiet', $two, $now);
    }
    return $now + random_int(...MCC_GOD_PAUSE);
}

/** What is left when the story is over. Nothing has to be undone: whatever is between them is theirs. */
function god_match_over(array $a, int $now, string $how = 'over'): void
{
    $p = $how === 'gone' ? 'done' : ($a['st']['p'] ?? 'done');
    $two = in_array($p, ['court', 'mates'], true) ? god_pair_two($a['who'], $a['other'], $now) : [];
    if (count($two) === 2 && ($p === 'mates' || (int)$two[$a['who']]['sweet'] === $a['other'])) {
        god_pair_say($a, 'end', $p === 'mates' ? 'mates_end' : 'left', $two, $now);
    }
}

/**
 * At most eight residents whom this one could marry: [userid => name], the nearest in level first. They live in the city this one lives in, or is in; are neither married nor walking out with anybody, and there is nothing
 * between the two. Empty for somebody who is not the marrying kind: anybody will do as a friend. Two queries.
 */
function god_pair_ideas(int $id): array
{
    global $db;
    $me = $db->row('SELECT `u`.`gender`, `u`.`level`, `u`.`location`, `u`.`username`, `r`.`home`, `r`.`rival`, COALESCE(`l`.`house`, 0) AS `house`, COALESCE(`l`.`spouse`, 0) AS `spouse`, `l`.`last` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1
        LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$id]);
    if ($me === null || !life_marries($id) || (int)$me['spouse'] > 0) {
        return [];
    }
    $same = life_likes($id);
    // who they are is worked out from their number, as life_marries() and life_likes() do, before anybody's row is looked at; `at_home` has the numbers
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username` FROM (SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE `r`.`state` = 1 AND `r`.`home` IN (?, ?) AND `r`.`userid` <> ? AND CRC32(CONCAT(\'marries \', `r`.`userid`)) % 100 < ' . MCC_LIFE_MARRIES . ' AND CRC32(CONCAT(\'likes \', `r`.`userid`)) % 12 ' . ($same ? '=' : '<>') . ' 0
            ORDER BY CRC32(CONCAT(?, `r`.`userid`)) LIMIT 300) AS `x`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `x`.`userid` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `x`.`userid`
        WHERE `u`.`user_level` = 0 AND `u`.`gender` ' . ($same ? '=' : '<>') . ' ? AND `l`.`spouse` = 0 AND `l`.`sweet` = 0 AND `l`.`gone` = 0 AND `l`.`last` <> ? AND (`l`.`house` = 0 OR `l`.`house` <> ?) AND `r`.`rival` <> ? AND `u`.`userid` <> ?
        ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?), `u`.`userid` LIMIT 8', [(int)$me['location'], (int)$me['home'], $id, "{$id} ", $me['gender'], (string)($me['last'] ?? life_last((string)$me['username'])), (int)$me['house'], $id, (int)$me['rival'], (int)$me['level']]);
    return array_map(resident_plain(...), array_column($rows, 'username', 'userid'));
}

/* ---- against each other ---- */

/** How it stands between two of them, from the side of $id: ['kind', 'a' => fights $id has won, 'b' => the other, 'last' => who won the last one], or null. */
function god_foes_score(int $id, int $other): ?array
{
    global $db;
    $t = $db->row('SELECT `kind`, `won_a`, `won_b`, `run` FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($id, $other), max($id, $other)]);
    if ($t === null) {
        return null;
    }
    $low = $id < $other;
    return ['kind' => (string)$t['kind'], 'a' => (int)$t[$low ? 'won_a' : 'won_b'], 'b' => (int)$t[$low ? 'won_b' : 'won_a'], 'last' => (int)$t['run'] === 0 ? 0 : ((int)$t['run'] > 0 ? min($id, $other) : max($id, $other))];
}

function god_foes_bar(array $x, bool $lock): ?string
{
    global $db;
    if ((int)$x['u']['gang'] > 0 && (int)$x['u']['gang'] === (int)$x['ou']['gang']) {
        return 'They are in the same gang, and gangs keep that sort of thing off the street. It would be a feud without a fight.';
    }
    if (($why = god_pair_taken($x, false)) !== null) {
        return $why;
    }
    if ((god_foes_score($x['id'], $x['other'])['kind'] ?? '') === 'feud') {
        return 'They have a feud on already. They do not need you for it.';
    }
    if (god_war_risk($x['id'], $x['other'], $lock)) {
        return 'There is a gang on either side of this, theirs or their family\'s, and a player in one of them or in one they would call. It could come to a war.';
    }
    if ((int)$db->value("SELECT COUNT(*) FROM `v4_resident_ties` WHERE `kind` = 'feud'", [], 0) >= resident_feuds_most()) {
        return 'There are ' . resident_feuds_most() . ' feuds on, and that is as many as the city can keep track of. Let one of them end.';
    }
    return null;
}

function god_foes_plan(array $x): array
{
    global $db;
    [$a, $b] = [god_pair_name($x['u']), god_pair_name($x['ou'])];
    $lives = god_pair_lives($x);
    $t = god_foes_score($x['id'], $x['other']);
    $out = ["{$a} and {$b} have a feud on from today. The city hears that they have fallen out, and it is on both their pages."];
    $out[] = 'They look for each other, and for nobody else. It is settled when one of them is ' . MCC_TIES_LEAD . ' fights ahead, and forgotten if neither raises a hand for ' . intdiv(MCC_TIES_COLD[1], 86400) . ' days. You let go after ' . MCC_GOD_PAIR_DAYS['against'] . ' days, and whatever is left of it is theirs.';
    if (in_array($x['r']['temper'], MCC_GOD_FOE_SOFT[1], true) && in_array($x['or']['temper'], MCC_GOD_FOE_SOFT[1], true)) {
        $out[] = 'Neither of them is any good at this. They may well make it up in a few days.';
    }
    if ($t !== null && $t['a'] + $t['b'] > 0) {
        $out[] = 'They have fought before: it is ' . $t['a'] . ' to ' . $t['b'] . (abs($t['a'] - $t['b']) > MCC_GOD_FOE_FRESH ? '. That is wiped, or it would be over at once.' : ', and that counts.');
    }
    if ((int)$lives[$x['id']]['spouse'] === $x['other']) {
        $out[] = 'THEY ARE MARRIED TO EACH OTHER. It ends that, within days.';
    } elseif ((int)$lives[$x['id']]['sweet'] === $x['other']) {
        $out[] = 'They are walking out together. It ends that.';
    }
    [$h, $o] = [great_get((int)$lives[$x['id']]['house']), great_get((int)$lives[$x['other']]['house'])];
    if ($h !== null && $o !== null) {
        $out[] = (int)$h['id'] === (int)$o['id'] ? 'They are both of the House of ' . $h['name'] . '. It cannot keep both, and the lesser one will be put out.' : "Once there have been blows, the houses of {$h['name']} and {$o['name']} may take it up.";
    }
    if ((int)$x['u']['location'] !== (int)$x['ou']['location']) {
        $out[] = 'They are in two cities. One of them will take the train, and pay for it.';
    }
    if (abs((int)$x['u']['level'] - (int)$x['ou']['level']) >= 20) {
        $out[] = 'It is not an even match: level ' . (int)$x['u']['level'] . ' against level ' . (int)$x['ou']['level'] . '.';
    }
    return $out;
}

function god_foes_go(array $x, int $act, int $now): array
{
    global $db;
    [$id, $other] = [$x['id'], $x['other']];
    [$a, $b] = [god_pair_name($x['u']), god_pair_name($x['ou'])];
    life_of($id);
    life_of($other);
    $lives = god_pair_lives($x, true);
    $two = [$id => $x['u'] + $x['r'], $other => $x['ou'] + $x['or']];
    $t = god_foes_score($id, $other) ?? ['a' => 0, 'b' => 0];
    $fresh = abs($t['a'] - $t['b']) > MCC_GOD_FOE_FRESH;
    $db->run("INSERT INTO `v4_resident_ties` (`a`, `b`, `kind`, `at`) VALUES (?, ?, 'feud', ?) ON DUPLICATE KEY UPDATE `kind` = 'feud', `at` = VALUES(`at`)" . ($fresh ? ', `won_a` = 0, `won_b` = 0, `run` = 0' : ''), [min($id, $other), max($id, $other), $now]);
    $db->exec('UPDATE `v4_residents` SET `rival` = IF(`userid` = ?, ?, ?) WHERE `userid` IN (?, ?)', [$id, $other, $id, $id, $other]);
    $n = $t['a'] + $t['b'];
    // with fights behind them it is said as the book always says it, which is how the paper can print it (Tales.php)
    resident_news('feud', $id, $n > 1 && !$fresh ? "and {$x['ou']['username']} have a feud on. {$n} fights so far, and it stands at {$t['a']} to {$t['b']}" : god_line('pairs', 'pub_foes', "{$act}", ['b' => $x['ou']['username']]), (int)$x['u']['location'], 2, $other);
    life_note($other, 'feud', "fell out with {$a} for good", $id);
    $db->exec("DELETE FROM `v4_god_hearts` WHERE `who` = ? AND `heart` = ? AND `kind` = 'follow'", [$id, $other]);                // friends no more, if they were
    $db->exec("DELETE FROM `v4_god_hearts` WHERE `who` = ? AND `heart` = ? AND `kind` = 'follow'", [$other, $id]);
    $me = ['id' => $act, 'who' => $id, 'other' => $other];
    god_pair_say($me, 'start', 'foes', $two, $now);
    if ((int)$lives[$id]['sweet'] === $other) {
        life_apart($id);
        god_pair_say($me, 'love', 'foes_love', $two, $now);
    }
    $st = ['p' => 'on', 'b' => $b, 's' => $fresh ? [0, 0] : [$t['a'], $t['b']], 'n' => 0, 'led' => 0];
    if ((int)$lives[$id]['house'] > 0 && (int)$lives[$id]['house'] === (int)$lives[$other]['house']) {
        $st['same'] = (int)$lives[$id]['house'];
    }
    return ['title' => "{$a} and {$b}, set against each other", 'said' => "{$a} and {$b} have fallen out.", 'st' => $st];
}

/** What has come of it since the last look: said, and passed on to their houses and gangs. Whether there was anything; null when it is over. */
function god_foes_look(array &$a, array $two, int $now): ?bool
{
    global $db;
    [$id, $other] = [$a['who'], $a['other']];
    $st = &$a['st'];
    $t = god_foes_score($id, $other);
    if ($t === null || $t['kind'] !== 'feud') {                          // the book says who had the last word, if anybody did
        $n = $db->row("SELECT `a`, `text` FROM `v4_resident_news` WHERE `a` IN (?, ?) AND `at` >= ? AND `kind` = 'feud' AND `b` IN (?, ?) AND `text` LIKE 'has settled%' ORDER BY `id` DESC LIMIT 1", [$id, $other, $a['began'], $id, $other]);
        if ($n !== null && preg_match('/by (\d+) fights to (\d+)$/', (string)$n['text'], $m) === 1) {
            [$w, $l] = (int)$n['a'] === $id ? [$id, $other] : [$other, $id];
            god_clout($w, MCC_GOD_FOE_CLOUT[0]);
            sway_give($l, MCC_GOD_FOE_CLOUT[1]);
            god_pair_say($a, 'end', 'settled', $two, $now, ['w' => god_pair_name($two[$w]), 'l' => god_pair_name($two[$l]), 'for' => $m[1], 'against' => $m[2]]);
        } else {
            god_pair_say($a, 'end', 'cooled', $two, $now);
        }
        god_pair_done($a, $now);
        return null;
    }
    [$da, $dz] = [max(0, $t['a'] - $st['s'][0]), max(0, $t['b'] - $st['s'][1])];
    $st['s'] = [$t['a'], $t['b']];
    $n = $da + $dz;
    if ($n === 0) {
        return false;
    }
    $st['n'] += $n;
    unset($st['w']);
    $w = $n === 1 ? ($da > 0 ? $id : $other) : ($t['last'] ?: $id);
    $l = $w === $id ? $other : $id;
    god_pair_say($a, 'fight', $n === 1 ? 'blow' : 'blows', $two, $now, ['w' => god_pair_name($two[$w]), 'l' => god_pair_name($two[$l]), 'n' => (string)$n, 'sa' => (string)$t['a'], 'sb' => (string)$t['b']]);
    if ($st['n'] < MCC_GOD_FOE_BLOWS) {
        return true;
    }
    if (!isset($st['kin'])) {                                            // their families, once
        $st['kin'] = 1;
        [$h, $o] = [(int)$two[$id]['house'], (int)$two[$other]['house']];
        if ($h > 0 && $o > 0 && $h !== $o && great_may_fall_out($h, $o) && !god_war_risk($id, $other) && ($h = great_get($h)) !== null && ($o = great_get($o)) !== null && great_feud($h, $o, 'blood', $id, $other)) {
            god_pair_say($a, 'house', 'foes_houses', $two, $now, ['ha' => great_name($h['name']), 'hb' => great_name($o['name'])]);
            return true;
        }
    }
    if (!isset($st['mate']) && (int)$two[$l]['gang'] > 0 && (int)$two[$l]['gang'] !== (int)$two[$w]['gang']) {              // and somebody of the loser's gang
        $st['mate'] = 1;
        $can = god_counted_on([$w]) !== null ? [] : $db->all('SELECT `u`.`userid`, `u`.`username` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`gang` = ? AND `u`.`user_level` = 0 AND `u`.`userid` <> ? AND `r`.`rival` = 0 AND `r`.`temper` NOT IN (\'kind\', \'nervy\') AND ' . MCC_STRING_FREE . '
            ORDER BY ABS(CAST(`u`.`level` AS SIGNED) - ?), `u`.`userid` LIMIT 3', [(int)$two[$l]['gang'], $l, (int)$two[$w]['level']]);
        $m = null;
        foreach ($can as $c) {                                           // one whose quarrel with them no player would pay for, or nobody
            if (god_may_quarrel((int)$c['userid'], $w)) {
                $m = $c;
                break;
            }
        }
        if ($m !== null && $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0', [$w, (int)$m['userid']]) === 1) {
            god_beat($a['id'], 'mate', god_line('pairs', 'foes_mate', "{$a['id']}", ['m' => god_pair_name($m), 'w' => god_pair_name($two[$w]), 'l' => god_pair_name($two[$l])]), (int)$m['userid'], $now);
        }
    }
    return true;
}

function god_foes_step(array &$a, int $now): int
{
    global $db;
    if (($a['st']['p'] ?? 'done') === 'done') {
        return 0;
    }
    [$id, $other] = [$a['who'], $a['other']];
    $two = god_pair_two($id, $other, $now);
    if (!isset($two[$id], $two[$other])) {
        return isset($two[$id]) ? god_pair_lost($a, $now) : 0;
    }
    $new = god_foes_look($a, $two, $now);
    if ($new === null) {
        return 0;
    }
    $st = &$a['st'];
    if (isset($st['same'])) {                                            // one house: it puts one of them out by itself (great_rift())
        foreach ([$id, $other] as $n) {
            if ((int)$two[$n]['house'] !== $st['same']) {
                $h = great_get($st['same']);
                unset($st['same']);
                $h === null || god_pair_say($a, 'house', 'foes_out', $two, $now, ['x' => god_pair_name($two[$n]), 'ha' => great_name($h['name'])]);
                break;
            }
        }
    }
    if ($new) {
        return $now + random_int(...MCC_GOD_PAUSE);
    }
    if ((int)$two[$id]['spouse'] === $other && (int)$two[$id]['met'] <= $now - MCC_LIFE_MEET) {          // an evening at home, as life_evening() has it for two with a feud
        if (isset($st['spared'])) {
            return $now + random_int(...MCC_GOD_PAUSE);
        }
        if (god_counted_on([$id, $other]) !== null || god_war_risk($id, $other)) {      // as below: a parting is a matter for two houses
            $st['spared'] = 1;
            god_pair_say($a, 'wait', 'foes_spared', $two, $now);
            return $now + random_int(...MCC_GOD_PAUSE);
        }
        $warm = (int)$two[$id]['warmth'] - 2;
        if ($warm <= MCC_LIFE_WARM[0]) {
            life_part($id, 'feud');
            god_pair_say($a, 'love', 'foes_part', $two, $now);
        } else {
            $db->exec('UPDATE `v4_lives` SET `warmth` = ?, `met` = ? WHERE `userid` IN (?, ?)', [$warm, $now, $id, $other]);
            god_pair_say($a, 'love', 'foes_home', $two, $now);
        }
        return $now + random_int(...MCC_GOD_PAUSE);
    }
    [$soft, $who] = MCC_GOD_FOE_SOFT;
    if ($now - $a['began'] >= $soft && in_array($two[$id]['temper'], $who, true) && in_array($two[$other]['temper'], $who, true)) {
        god_pair_peace($two[$id], $two[$other], true, "{$a['id']}");
        god_pair_say($a, 'end', 'soft', $two, $now);
        return god_pair_done($a, $now);
    }
    if ($st['led'] > $now - MCC_GOD_FOE_REST) {
        return $st['led'] + MCC_GOD_FOE_REST + random_int(600, 7200);
    }
    if (isset($st['spared'])) {
        return $now + random_int(...MCC_GOD_PAUSE);
    }
    if (god_counted_on([$id, $other]) !== null || god_war_risk($id, $other)) {      // somebody has taken a room or a post since, or a chair in a gang of theirs. They are left alone from here on
        $st['spared'] = 1;
        god_pair_say($a, 'wait', 'foes_spared', $two, $now);
        return $now + random_int(...MCC_GOD_PAUSE);
    }
    // whoever lost the last one wants it back; before there has been one, whoever is quicker to take offence
    $keen = fn (int $n): int => (int)(resident_words()['tempers'][$two[$n]['temper']][4] ?? 50);
    $last = $st['n'] > 0 ? (int)(god_foes_score($id, $other)['last'] ?? 0) : 0;
    $first = $last > 0 ? ($last === $id ? $other : $id) : ($keen($other) > $keen($id) ? $other : $id);
    [$what, $whose] = god_pair_meet($two, $first, $now);
    if ($what !== 'here') {
        return god_pair_wait($a, $two, $what, $whose, 'foes_', $now);
    }
    if (string_busy([$id, $other])) {                                    // a player has begun on one of them, and has paid for it
        return $now + 3600 + random_int(0, 3600);
    }
    if ((int)$two[$id]['gang'] > 0 && ((int)$two[$id]['gang'] === (int)$two[$other]['gang'] || fight_at_war((int)$two[$id]['gang'], (int)$two[$other]['gang']))) {
        return $now + random_int(...MCC_GOD_PAUSE);                      // a fight in a war costs a gang its respect, and there may be a player in it: that is for them to begin
    }
    foreach ([$first, $first === $id ? $other : $id] as $n) {
        [$u, $them] = [$two[$n], $two[$n === $id ? $other : $id]];
        if ((int)$u['hp'] < (int)$u['maxhp'] * 0.6 || (int)$u['energy'] < (int)$u['maxenergy'] * MCC_FIGHT_ENERGY || (int)$them['hp'] <= (int)$them['maxhp'] / 2) {
            continue;                                                    // as resident_street() has it
        }
        if (resident_as($u, fn (): string => resident_fight($n, (int)$them['userid'], ['leave', 'leave', 'hospitalise'][random_int(0, 2)])) !== '') {
            $st['led'] = $now;
            god_foes_look($a, $two, $now);
            return ($st['p'] ?? '') === 'done' ? 0 : $now + MCC_GOD_FOE_REST + random_int(600, 7200);
        }
    }
    if (($st['w'] ?? '') !== 'shy') {
        $st['w'] = 'shy';
        god_pair_say($a, 'wait', 'foes_shy', $two, $now);
    }
    return $now + random_int(...MCC_GOD_PAUSE);
}

/** Let go of. The feud is a feud like any other by now, and stays. */
function god_foes_over(array $a, int $now, string $how = 'over'): void
{
    if ($how === 'gone' || ($a['st']['p'] ?? 'done') === 'done') {
        return;
    }
    $two = god_pair_two($a['who'], $a['other'], $now);
    $t = count($two) === 2 ? god_foes_score($a['who'], $a['other']) : null;
    if ($t !== null && $t['kind'] === 'feud') {
        god_pair_say($a, 'end', 'foes_left', $two, $now, ['sa' => (string)$t['a'], 'sb' => (string)$t['b']]);
    }
}

/**
 * At most eight residents to set this one against: [userid => name]. They are in the same city, near in level, not of the same gang, and no feud is on between the two; nobody a player lodges, employs, has a job open with or
 * stands behind. Whoever they cannot stand already is first. Two queries.
 */
function god_foe_ideas(int $id): array
{
    global $db;
    $me = $db->row('SELECT `u`.`level`, `u`.`location`, `u`.`gang`, `r`.`rival` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$id]);
    if ($me === null) {
        return [];
    }
    [$level, $gang] = [(int)$me['level'], (int)$me['gang']];
    $theirs = implode(' ', array_map(fn (string $t): string => "AND NOT EXISTS (SELECT 1 FROM `v4_firms` AS `f` INNER JOIN `{$t}` AS `s` ON `s`.`firm` = `f`.`id` INNER JOIN `users` AS `p` ON `p`.`userid` = `s`.`userid` AND `p`.`user_level` <> 0 WHERE `f`.`owner` = `r`.`userid` AND `f`.`state` <> 'closed')", ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks']));        // harrow_spared()
    $rows = $db->all('SELECT `u`.`userid`, `u`.`username` FROM ((SELECT `userid` FROM `users` FORCE INDEX (`v8_town`) WHERE `location` = ? AND `user_level` = 0 AND `level` BETWEEN ? AND ? ORDER BY `level` DESC LIMIT 40) UNION (SELECT `userid` FROM `users` FORCE INDEX (`v8_town`) WHERE `location` = ? AND `user_level` = 0 AND `level` BETWEEN ? AND ? ORDER BY `level` LIMIT 40)
            UNION (SELECT `userid` FROM `users` WHERE `userid` = ? AND `user_level` = 0)) AS `x`
        INNER JOIN `users` AS `u` ON `u`.`userid` = `x`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `x`.`userid` AND `r`.`state` = 1
        WHERE `u`.`userid` <> ? AND (`u`.`gang` = 0 OR `u`.`gang` <> ?) AND NOT EXISTS (SELECT 1 FROM `v4_resident_ties` AS `t` WHERE `t`.`a` = LEAST(`u`.`userid`, ?) AND `t`.`b` = GREATEST(`u`.`userid`, ?) AND `t`.`kind` = \'feud\')
            AND NOT EXISTS (SELECT 1 FROM `v4_king_patrons` AS `k` WHERE `k`.`climber` = `r`.`userid`) ' . $theirs . ' AND ' . MCC_STRING_FREE . '
        ORDER BY `u`.`userid` = ? DESC, ABS(CAST(`u`.`level` AS SIGNED) - ?), `u`.`userid` LIMIT 8',
        [(int)$me['location'], $level - 15, $level, (int)$me['location'], $level + 1, $level + 15, (int)$me['rival'], $id, $gang, $id, $id, (int)$me['rival'], $level]);
    return array_map(resident_plain(...), array_column($rows, 'username', 'userid'));
}

/* ---- the two powers ---- */

god_power('match', ['name' => 'Bring two together', 'line' => 'Two of them meet. A wedding, if they are the kind for it and it goes well. Friends for good, if they are not.', 'icon' => 'heart', 'group' => 'pair', 'days' => MCC_GOD_PAIR_DAYS['match'], 'rest' => 3, 'fields' => ['other'],
    'bar' => god_match_bar(...), 'plan' => god_match_plan(...), 'go' => god_match_go(...), 'step' => god_match_step(...), 'over' => god_match_over(...)]);
god_power('against', ['name' => 'Set two against each other', 'line' => 'Two of them fall out, and have it out in the street. Their families and their gangs may join in.', 'icon' => 'swords', 'group' => 'pair', 'harm' => true, 'days' => MCC_GOD_PAIR_DAYS['against'], 'rest' => 7, 'fields' => ['other'],
    'bar' => god_foes_bar(...), 'plan' => god_foes_plan(...), 'go' => god_foes_go(...), 'step' => god_foes_step(...), 'over' => god_foes_over(...)]);
