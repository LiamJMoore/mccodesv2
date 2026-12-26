<?php
declare(strict_types=1);

/**
 * LMCodes: what the others make of it. The Hand (God.php) touches one life, and god_ripple() looks at those round it, a few at a time over the days the story goes on: who begins to follow them,
 * who cannot bear it, and what their family will not forget. It is called at every step of every story, after the power's own part and in the same transaction.
 *
 * WHO FEELS ANYTHING. They come from where they would come from: the family (v4_lives), their own gang, the same city near their level, whoever has them for a rival already, and the gang of the
 * other one when there are two in a story. What a power is to other people is its mood (MCC_GOD_TONES), and which way somebody leans in that mood is their temper (MCC_GOD_LEANS).
 *
 * WHAT IT DOES. A heart is a row in v4_god_hearts and is only seen in the room. What comes of hearts is real and goes by the game's rules: somebody without a gang takes a chair in the gang of a president
 * they follow, if there is one going and two are left for players; followers are worth a little clout; whoever envies them and had no rival has one now, and the street does the rest; a family's name
 * gains or loses; and heads of two houses may fall out, or let a feud lie, when great_may_fall_out() and the rest of ResidentHouses.php would have it.
 * Residents only, all of it. No player follows, envies, or loses anything, and nobody a player is counting on is given an enemy or loses clout here.
 *
 * MEMORY. The rows outlive the story, and so do the acts: god_remembered(). Good luck for the second time in one family is not met like the first, and neither is bad luck after good. Hearts fade: old ones
 * go when a story begins, and those of people who have left with them.
 *
 * WHAT IT COSTS. Two reads of who they are and who feels what, and then one thing: some people are looked for, or something comes of those there are. About six queries; a chair in a gang takes
 * a dozen, and there are two of those in a story at the most.
 */
const MCC_GOD_HEARTS = ['follow' => 12, 'envy' => 6, 'recall' => 8];       // round one person, whatever the story
const MCC_GOD_HEARTS_ONCE = 3;             // people at one step
const MCC_GOD_HEARTS_REST = 9000;          // seconds between two looks in one story, however often its power has something to do
const MCC_GOD_HEARTS_FADE = [14 * 86400, 60 * 86400];                      // followers and the envious are forgotten after the first when a new story begins, and every row after the second
const MCC_GOD_HEARTS_SWAY = [6, 4];        // clout one story may bring by its followers, and lose by those who draw back
const MCC_GOD_HEARTS_JOIN = [2, 25];       // chairs taken in the gang of somebody they follow, in one story, and how many levels from its people they may be
const MCC_GOD_HEARTS_RIVALS = 2;           // in one story
const MCC_GOD_HEARTS_NOTES = 3;
const MCC_GOD_HEARTS_TURNS = 4;            // people of an earlier story who think again in this one
const MCC_GOD_HEARTS_LESS = 40;            // by up to so many in a hundred a story falls short of the most people it may bring
const MCC_GOD_HEARTS_CROWD = 6;            // followers it takes before the city remarks on it
const MCC_GOD_HEARTS_PASSED = 50;          // how much somebody has to want power (resident_drive()) to mind that another in the gang was raised and they were not
const MCC_GOD_HEARTS_PEACE = [10 * 86400, 2];      // a feud nobody has fought for so long, and with no more than so many fights in it, can be let lie
const MCC_GOD_REMEMBERS = 90 * 86400;      // how far back a family looks

/** What a power is to other people. One that is not here is 'still'. */
const MCC_GOD_TONES = ['bless' => 'good', 'rich' => 'good', 'talent' => 'good', 'gang' => 'up', 'firm' => 'up', 'ballot' => 'up', 'match' => 'joy', 'against' => 'feud', 'curse' => 'bad', 'poor' => 'bad', 'ill' => 'bad', 'arrest' => 'bad', 'whisper' => 'still', 'whisperof' => 'still'];
/** How many of each kind one story may bring, and where they are looked for, in turn. */
const MCC_GOD_MOODS = [
    'good' => [['follow' => 10, 'envy' => 4, 'recall' => 6], ['family', 'town', 'mates', 'town', 'rivals']],
    'up' => [['follow' => 12, 'envy' => 5, 'recall' => 6], ['family', 'mates', 'town', 'rivals', 'town']],
    'joy' => [['follow' => 6, 'envy' => 2, 'recall' => 8], ['family', 'mates', 'town', 'theirs']],
    'bad' => [['follow' => 6, 'envy' => 4, 'recall' => 8], ['family', 'rivals', 'mates', 'town']],
    'feud' => [['follow' => 6, 'envy' => 5, 'recall' => 6], ['family', 'mates', 'theirs', 'town', 'rivals']],
    'still' => [['follow' => 2, 'envy' => 1, 'recall' => 2], ['family', 'mates', 'town']],
];
/** Which way a temper leans when it sees that happen to somebody else: above nothing towards them, below it away. */
const MCC_GOD_LEANS = [
    'good' => ['kind' => 3, 'nervy' => 2, 'hot' => 1, 'cold' => 0, 'sly' => -2, 'proud' => -3],
    'up' => ['kind' => 2, 'nervy' => 3, 'hot' => 1, 'cold' => 0, 'sly' => 2, 'proud' => -3],
    'joy' => ['kind' => 3, 'nervy' => 2, 'hot' => 1, 'cold' => 0, 'sly' => -2, 'proud' => -1],
    'bad' => ['kind' => 4, 'nervy' => -2, 'hot' => 2, 'cold' => -1, 'sly' => -3, 'proud' => -2],
    'feud' => ['kind' => 1, 'nervy' => -2, 'hot' => 3, 'cold' => 0, 'sly' => -2, 'proud' => 2],
    'still' => ['kind' => 2, 'nervy' => 1, 'hot' => 0, 'cold' => 0, 'sly' => -1, 'proud' => -1],
];
/** The same for the family, who cannot walk away. In a bad week the proud ones close ranks. */
const MCC_GOD_KIN = [
    'good' => ['kind' => 3, 'nervy' => 2, 'hot' => 2, 'cold' => 1, 'sly' => 1, 'proud' => -1],
    'up' => ['kind' => 3, 'nervy' => 2, 'hot' => 2, 'cold' => 1, 'sly' => 2, 'proud' => -1],
    'joy' => ['kind' => 4, 'nervy' => 2, 'hot' => 2, 'cold' => 1, 'sly' => 1, 'proud' => 1],
    'bad' => ['kind' => 4, 'nervy' => -1, 'hot' => 4, 'cold' => -1, 'sly' => -2, 'proud' => 3],
    'feud' => ['kind' => 1, 'nervy' => -2, 'hot' => 4, 'cold' => 1, 'sly' => -1, 'proud' => 3],
    'still' => ['kind' => 2, 'nervy' => 1, 'hot' => 1, 'cold' => 1, 'sly' => 1, 'proud' => 1],
];
/** What a house's name gets out of it, once in a story: when its people warm to it, and when they do not. */
const MCC_GOD_FAME = ['good' => [1, 0], 'up' => [2, 1], 'joy' => [1, 0], 'bad' => [-1, -3], 'feud' => [0, -1], 'still' => [0, 0]];

/** 1 for a mood that is a good thing, -1 for one that is not, 0 for neither. */
function god_mood_way(string $mood): int
{
    return ['good' => 1, 'up' => 1, 'joy' => 1, 'bad' => -1, 'feud' => -1][$mood] ?? 0;
}

/**
 * What has been done to this one and their family lately. ['own' => ['good' => n, 'bad' => n], 'family' => the same for the rest of the house, 'warm' => what their family's feelings for them come to,
 * 'last' => the latest that was either, or null, 'acts' => up to twelve, the latest first: id, power, way (1, -1, 0), who, name, own, began, ended]. $but: a story to leave out. One query.
 */
function god_remembered(int $id, int $but = 0): array
{
    global $db;
    $out = ['own' => ['good' => 0, 'bad' => 0], 'family' => ['good' => 0, 'bad' => 0], 'warm' => 0, 'last' => null, 'acts' => []];
    foreach ($db->all("SELECT `a`.`id`, `a`.`power`, `a`.`who`, `a`.`began`, `a`.`ended`, `u`.`username`, (SELECT SUM(`h`.`warmth`) FROM `v4_god_hearts` AS `h` WHERE `h`.`who` = ? AND `h`.`kind` = 'recall') AS `warm`
        FROM (SELECT ? AS `userid` UNION SELECT `k`.`userid` FROM `v4_lives` AS `m` INNER JOIN `v4_lives` AS `k` ON `k`.`house` = `m`.`house` AND `k`.`gone` = 0 WHERE `m`.`userid` = ? AND `m`.`house` > 0) AS `x`
        INNER JOIN `v4_god_acts` AS `a` ON `a`.`who` = `x`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `a`.`who` WHERE `a`.`id` <> ? AND `a`.`began` > ? ORDER BY `a`.`id` DESC LIMIT 12", [$id, $id, $id, $but, time() - MCC_GOD_REMEMBERS]) as $a) {
        $way = god_mood_way(MCC_GOD_TONES[$a['power']] ?? 'still');
        $own = (int)$a['who'] === $id;
        $one = ['id' => (int)$a['id'], 'power' => (string)$a['power'], 'way' => $way, 'who' => (int)$a['who'], 'name' => resident_plain((string)$a['username']), 'own' => $own, 'began' => (int)$a['began'], 'ended' => (int)$a['ended']];
        $out['acts'][] = $one;
        $out['warm'] = (int)$a['warm'];
        if ($way !== 0) {
            $out[$own ? 'own' : 'family'][$way > 0 ? 'good' : 'bad']++;
            $out['last'] ??= $one;
        }
    }
    return $out;
}

/** How many of each kind this story may bring. $m: '' the first time, 'again' when the last thing in the family was of the same sort, 'turn' when it was the other. $act: some stories draw a smaller crowd than others. */
function god_ripple_caps(string $mood, string $m, int $act = 0): array
{
    $caps = MCC_GOD_MOODS[$mood][0];
    $way = god_mood_way($mood);
    if ($m === 'again') {                                                // luck twice is one too many for the neighbours, and pity wears thin
        $caps['follow'] = intdiv($caps['follow'] + 1, 2);
        $caps['envy'] += $way > 0 ? 2 : 0;
    } elseif ($m === 'turn') {                                           // everybody likes somebody who gets up again. Whoever was up and is down has an audience too
        $caps[$way > 0 ? 'follow' : 'envy'] += $way > 0 ? 3 : 2;
    }
    foreach ($caps as $kind => $n) {
        $less = $act === 0 || $kind === 'recall' ? 0 : crc32("{$act}/{$kind}") % MCC_GOD_HEARTS_LESS;
        $caps[$kind] = max(1, intdiv(min($n, MCC_GOD_HEARTS[$kind]) * (100 - $less) + 50, 100));
    }
    return $caps;
}

/** Whom it is about, with everything round them that matters here, and their hearts: null when they are not in the city. Two queries. */
function god_ripple_of(int $id, int $other): ?array
{
    global $db;
    $x = $db->row('SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang`, `u`.`location`, `r`.`rival`, COALESCE(`l`.`spouse`, 0) AS `spouse`, COALESCE(`l`.`sweet`, 0) AS `sweet`, COALESCE(`l`.`heir`, 0) AS `heir`, `h`.`id` AS `house`, `h`.`name` AS `house_name`, `h`.`head`, `h`.`city` AS `house_city`, `h`.`standing`,
        `g`.`gangNAME`, `g`.`gangPRESIDENT`, `g`.`gangCAPACITY`, `x`.`city` AS `gang_city`, `x`.`charter`, `x`.`members`, `x`.`near`, COALESCE(`c`.`cityminlevel`, 1) AS `least`, `o`.`gang` AS `other_gang`, `o`.`username` AS `other_name`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` LEFT JOIN `v4_great` AS `h` ON `h`.`id` = `l`.`house` AND `h`.`ended` = 0
        LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `u`.`gang` LEFT JOIN `cities` AS `c` ON `c`.`cityid` = `x`.`city` LEFT JOIN `users` AS `o` ON `o`.`userid` = ? AND `o`.`user_level` = 0
        WHERE `u`.`userid` = ? AND `u`.`user_level` = 0', [$other, $id]);
    if ($x === null) {
        return null;
    }
    foreach (['userid', 'level', 'gang', 'location', 'rival', 'spouse', 'sweet', 'heir', 'house', 'head', 'house_city', 'standing', 'gangPRESIDENT', 'gangCAPACITY', 'gang_city', 'members', 'near', 'least', 'other_gang'] as $k) {
        $x[$k] = (int)$x[$k];
    }
    $x['name'] = resident_plain((string)$x['username']);
    $x['other'] = $other;
    $x['chair'] = $x['gang_city'] > 0 && $x['gangPRESIDENT'] === $id;
    $x['hearts'] = [];
    foreach ($db->all('SELECT `h`.`heart`, `h`.`kind`, `h`.`warmth`, `h`.`act`, `h`.`at`, `u`.`username`, `u`.`level`, `u`.`gang`, `r`.`state`, `r`.`rival`, `r`.`temper`, COALESCE(`l`.`house`, 0) AS `house` FROM `v4_god_hearts` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`heart`
        LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`heart` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `h`.`heart` WHERE `h`.`who` = ? ORDER BY `h`.`heart`', [$id]) as $h) {
        foreach (['heart', 'warmth', 'act', 'at', 'level', 'gang', 'state', 'rival', 'house'] as $k) {
            $h[$k] = (int)$h[$k];
        }
        $h['name'] = resident_plain((string)$h['username']);
        $x['hearts'][$h['heart']] = $h;
    }
    return $x;
}

/** Do something to what others may be holding: the rest of the story does not wait for it. A row somebody has undoes this alone, and so does a refusal. Whether it was done. */
function god_ripple_try(callable $do): bool
{
    global $db;
    try {
        return $db->attempt($do);
    } catch (DbDeadlock $e) {
        throw $e;                                                        // all of the step has gone with it
    } catch (Throwable $e) {
        if (str_starts_with($e->getMessage(), '1205')) {
            return false;
        }
        throw $e;
    }
}

/** A line about it for the room. $n: how many {them} are, for the words that depend on it. */
function god_ripple_says(array $a, int $now, string $kind, string $key, array $with, int $who = 0, int $n = 1): void
{
    $with += $n === 1 ? ['have' => 'has', 'are' => 'is', 'were' => 'was', 'call' => 'calls'] : ['have' => 'have', 'are' => 'are', 'were' => 'were', 'call' => 'call'];
    $with = array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with));
    $all = god_words('ripples')[$key];
    $turn = crc32("{$a['id']}/{$key}") % count($all) + intdiv($a['st']['rip']['n'] ?? 0, 2);        // one after the other from there: a story does not say the same thing twice in a row
    god_beat($a['id'], $kind, ucfirst(strtr($all[$turn % count($all)], $with)), $who, $now);
}

/** "Ada Bell, Dan Moss and Vi Sand". */
function god_ripple_names(array $names): string
{
    $last = (string)array_pop($names);
    return $names ? implode(', ', $names) . " and {$last}" : $last;
}

/** What others make of a story: some people now, and something that comes of it another time. In the step's transaction. What it has got to is $a['st']['rip']. */
function god_ripple(array &$a, int $now): void
{
    $s = ($a['st']['rip'] ?? []) + ['n' => 0, 't' => 0, 'm' => '', 'w' => 0, 'from' => 0, 'sum' => 0, 'sway' => 0, 'lost' => 0, 'joined' => 0, 'rivals' => 0, 'notes' => 0, 'turns' => 0, 'house' => 0, 'crowd' => 0, 'fame' => 0, 'full' => 0];
    if ($now < $s['t']) {
        return;
    }
    $x = god_ripple_of($a['who'], $a['other']);
    if ($x === null) {
        return;
    }
    $mood = $a['power'] === 'match' && ($a['st']['p'] ?? '') === 'mates' ? 'good' : MCC_GOD_TONES[$a['power']] ?? 'still';         // two friends are nobody's lost hope
    $s['t'] = $now + MCC_GOD_HEARTS_REST;
    $n = $s['n']++;
    $a['st']['rip'] = $s;
    if ($n === 0) {
        god_ripple_begin($a, $s, $x, $mood, $now);
    } elseif ($n % 2 === 1 || !god_ripple_comes($a, $s, $x, $mood, $now)) {
        god_ripple_gather($a, $s, $x, $mood, $now);
    }
    $a['st']['rip'] = $s;
}

/** The first look: what is old is forgotten, and what the family has seen before is remembered. */
function god_ripple_begin(array $a, array &$s, array $x, string $mood, int $now): void
{
    global $db;
    [$soon, $late] = MCC_GOD_HEARTS_FADE;
    $gone = array_keys(array_filter($x['hearts'], fn (array $h): bool => $h['state'] !== 1 || $h['at'] < $now - $late || ($h['kind'] !== 'recall' && $h['at'] < $now - $soon)));
    if ($gone) {
        $db->exec('DELETE FROM `v4_god_hearts` WHERE `who` = ? AND `heart` IN (' . implode(', ', $gone) . ')', [$a['who']]);
    }
    $db->exec('DELETE FROM `v4_god_hearts` WHERE `at` < ? LIMIT 100', [$now - $late]);
    $way = god_mood_way($mood);
    $last = $way === 0 ? null : god_remembered($a['who'], $a['id'])['last'];
    if ($last !== null) {
        $s['m'] = $last['way'] === $way ? 'again' : 'turn';
        god_ripple_says($a, $now, 'memory', $s['m'] . ($way > 0 ? '_good' : '_bad') . ($last['own'] ? '' : '_family'), ['who' => $x['name'], 'kin' => $last['name'], 'house' => $x['house'] > 0 ? great_name((string)$x['house_name']) : 'the family'], $last['own'] ? 0 : $last['who']);
    }
}

/* ---- people ---- */

/** Some of those who might feel something about it, from the next place in turn that has anybody in it. [where, rows]. The family is asked in every story, whatever it made of the last one. No more than one query. */
function god_ripple_near(array &$s, array $x, string $mood, int $act): array
{
    global $db;
    $from = MCC_GOD_MOODS[$mood][1];
    for ($i = 0; $i < count($from); $i++) {
        $where = $from[$s['from']++ % count($from)];
        if (match ($where) {
            'family' => $x['house'] > 0 || $x['spouse'] > 0 || $x['heir'] > 0,
            'mates' => $x['gang'] > 0,
            'theirs' => $x['other_gang'] > 0 && $x['other_gang'] !== $x['gang'],
            default => true,
        }) {
            break;
        }
    }
    $done = array_filter($x['hearts'], fn (array $h): bool => $where !== 'family' || $h['kind'] !== 'recall' || $h['act'] === $act);
    $not = implode(', ', array_filter([$x['userid'], $x['other'], ...array_keys($done)]));
    $sql = 'SELECT `u`.`userid`, `u`.`username`, `u`.`level`, `u`.`gang`, `r`.`temper`, `r`.`rival`, COALESCE(`l`.`house`, 0) AS `house` FROM ';
    $live = " INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `u`.`user_level` = 0 AND `u`.`userid` NOT IN ({$not})";
    if ($where === 'town') {
        $w = min(100, 8 + 12 * $s['w']);                                 // further off every time there were too few
        $low = max(1, $x['level'] - random_int(intdiv($w, 4), $w));
        $rows = $db->all($sql . "`users` AS `u`{$live} AND `u`.`location` = ? AND `u`.`level` BETWEEN ? AND ?" . ($s['w'] === 0 ? " AND MOD(`u`.`userid` + {$s['n']}, 3) = 0" : '') . ' LIMIT 12', [$x['location'], $low, $x['level'] + $w]);
        $s['w'] = count($rows) < MCC_GOD_HEARTS_ONCE ? min(8, $s['w'] + 1) : $s['w'];
    } else {
        $rows = match ($where) {
            'family' => $db->all($sql . "(SELECT `userid` FROM `v4_lives` WHERE `house` = ? AND `house` > 0 AND `gone` = 0 UNION SELECT `userid` FROM `v4_lives` WHERE `userid` IN (?, ?, ?)) AS `k` INNER JOIN `users` AS `u` ON `u`.`userid` = `k`.`userid`{$live} LIMIT 24", [$x['house'], $x['spouse'], $x['heir'], $x['sweet']]),
            'mates' => $db->all($sql . "`users` AS `u`{$live} AND `u`.`gang` = ? LIMIT 24", [$x['gang']]),
            'theirs' => $db->all($sql . "`users` AS `u`{$live} AND `u`.`gang` = ? LIMIT 24", [$x['other_gang']]),
            'rivals' => $db->all($sql . "`v4_residents` AS `v` INNER JOIN `users` AS `u` ON `u`.`userid` = `v`.`userid`{$live} AND `v`.`rival` = ? AND `v`.`state` = 1 LIMIT 12", [$x['userid']]),
        };
    }
    $kin = fn (array $r): bool => ($x['house'] > 0 && (int)$r['house'] === $x['house']) || in_array((int)$r['userid'], [$x['spouse'], $x['heir'], $x['sweet']], true);
    return [$where, $where === 'family' ? $rows : array_values(array_filter($rows, fn (array $r): bool => !$kin($r)))];
}

/** What one of these feels about it: [kind, warmth], or null when it is nothing to them. $r: a row of god_ripple_near(). */
function god_ripple_feels(array $r, array $x, string $mood, string $where, string $m): ?array
{
    $temper = (string)$r['temper'];
    $way = god_mood_way($mood);
    if ($where === 'family') {
        $warm = (MCC_GOD_KIN[$mood][$temper] ?? 1) + ((int)$r['userid'] === $x['spouse'] ? 2 : 0) + ($m === 'turn' ? 1 : 0) - ($m === 'again' && $way < 0 ? 2 : 0);
        return ['recall', $warm === 0 ? 1 : $warm];
    }
    $lean = MCC_GOD_LEANS[$mood][$temper] ?? 0;
    $gap = abs((int)$r['level'] - $x['level']);
    $mate = $x['gang'] > 0 && (int)$r['gang'] === $x['gang'];
    if ((int)$r['rival'] === $x['userid']) {
        $lean = -6;
    } elseif ($where === 'theirs') {
        $lean = $mood === 'feud' ? -2 - ($temper === 'hot' ? 2 : 0) : $lean;                       // the other one's people take the other one's side
    } elseif ($mate) {
        $lean += $mood === 'up' && (int)$r['level'] >= $x['level'] && resident_drive((int)$r['userid']) >= MCC_GOD_HEARTS_PASSED ? -4 : 1;
    } elseif ($mood === 'up' && (int)$r['gang'] === 0) {
        $lean++;                                                         // somebody to belong to
    }
    $lean -= $gap <= 2 && in_array($temper, ['proud', 'sly'], true) ? 1 : 0;
    $lean += $lean === 0 ? random_int(-1, 1) : 0;
    if ($lean > 0) {
        return ['follow', min(10, $lean)];
    }
    if ($lean === 0) {
        return null;
    }
    if ($way < 0 && (int)$r['rival'] !== $x['userid'] && $where !== 'theirs' && !in_array($temper, ['sly', 'proud'], true)) {
        return $mate ? ['recall', $lean] : null;                         // not glad of it, only not to be found: that takes having been a friend
    }
    return ['envy', max(-10, $lean)];
}

/** Look for a few more. Whoever there are most chairs left for comes first, so that a story has both sorts in it. */
function god_ripple_gather(array $a, array &$s, array $x, string $mood, int $now): void
{
    global $db;
    $left = god_ripple_caps($mood, $s['m'], $a['id']);
    $caps = $left;
    $all = MCC_GOD_HEARTS;
    foreach ($x['hearts'] as $h) {
        $all[$h['kind']]--;
        $left[$h['kind']] -= $h['act'] === $a['id'] ? 1 : 0;
    }
    foreach ($left as $kind => $n) {
        $left[$kind] = max(0, $kind === 'recall' ? $n : min($n, $all[$kind]));
    }
    if (array_sum($left) === 0) {
        return;
    }
    [$where, $rows] = god_ripple_near($s, $x, $mood, $a['id']);
    $by = [];
    foreach ($rows as $r) {
        $feels = god_ripple_feels($r, $x, $mood, $where, $s['m']);
        if ($feels !== null && $left[$feels[0]] > 0 && ($all[$feels[0]] > 0 || isset($x['hearts'][(int)$r['userid']]))) {      // who remembered something already takes nobody's place
            $side = $feels[0] === 'recall' ? ($feels[1] > 0 ? 'near' : 'far') : $feels[0];
            $by[$side][] = ['id' => (int)$r['userid'], 'name' => resident_plain((string)$r['username']), 'kind' => $feels[0], 'warmth' => $feels[1]];
        }
    }
    if (!$by) {
        return;
    }
    $side = array_key_first($by);
    $of = ['near' => 'recall', 'far' => 'recall'];
    foreach (array_keys($by) as $k) {
        [$one, $two] = [$of[$k] ?? $k, $of[$side] ?? $side];
        if ($one === $two ? count($by[$k]) > count($by[$side]) : $left[$one] / $caps[$one] > $left[$two] / $caps[$two]) {
            $side = $k;
        }
    }
    $got = $by[$side];
    usort($got, fn (array $p, array $q): int => abs($q['warmth']) <=> abs($p['warmth']) ?: crc32("{$a['id']}/{$p['id']}") <=> crc32("{$a['id']}/{$q['id']}"));
    $kind = $got[0]['kind'];
    $got = array_slice($got, 0, min(MCC_GOD_HEARTS_ONCE, $left[$kind]));
    $more = 0;
    $got = array_values(array_filter($got, function (array $g) use ($x, $all, $kind, &$more): bool {
        return isset($x['hearts'][$g['id']]) || ++$more <= $all[$kind];
    }));
    $db->run('INSERT INTO `v4_god_hearts` (`who`, `heart`, `kind`, `warmth`, `act`, `at`) VALUES ' . implode(', ', array_fill(0, count($got), '(?, ?, ?, ?, ?, ?)')) . ' ON DUPLICATE KEY UPDATE `kind` = VALUES(`kind`), `warmth` = VALUES(`warmth`), `act` = VALUES(`act`), `at` = VALUES(`at`)',
        array_merge(...array_map(fn (array $g): array => [$a['who'], $g['id'], $kind, $g['warmth'], $a['id'], $now], $got)));
    $as = $where === 'family' ? 'family' : ($side === 'far' ? 'drift' : $kind);
    $key = match ($as) {
        'family' => ($side === 'near' ? 'near_' : 'far_') . $mood,
        'drift' => 'drift',
        default => "{$kind}_{$mood}" . ($where === 'mates' ? '_mates' : ''),
    };
    god_ripple_says($a, $now, $as, isset(god_words('ripples')[$key]) ? $key : "{$kind}_{$mood}", ['who' => $x['name'], 'them' => god_ripple_names(array_column($got, 'name')), 'gang' => $x['gangNAME'] === null ? 'the gang' : resident_plain(gang_plain((string)$x['gangNAME'])), 'other' => resident_plain((string)$x['other_name'])], $got[0]['id'], count($got));
    god_ripple_counts($a, $s, $x, $mood, $where, $side, $got);
}

/** What it is worth that these feel so: clout for whoever has people behind them, and a name for the house. */
function god_ripple_counts(array $a, array &$s, array $x, string $mood, string $where, string $side, array $got): void
{
    [$most, $least] = MCC_GOD_HEARTS_SWAY;
    if ($where === 'family') {
        $s['sum'] += array_sum(array_column($got, 'warmth'));
        $by = MCC_GOD_FAME[$mood][$s['sum'] > 0 ? 0 : 1] - ($mood === 'bad' && $s['m'] === 'again' ? 1 : 0);
        if ($s['fame'] === 0 && $x['house'] > 0 && $by !== 0 && god_ripple_try(function () use ($x, $by): bool {
            great_fame($x['house'], $by);
            return true;
        })) {
            $s['fame'] = $by;
        }
    } elseif ($side === 'follow' && $mood !== 'still' && ($n = min(count($got), $most - $s['sway'])) > 0) {
        sway_give($a['who'], $n);
        $s['sway'] += $n;
    } elseif ($side !== 'follow' && $mood === 'bad' && ($n = min(count($got), $least - $s['lost'])) > 0 && god_counted_on([$a['who']]) === null) {
        sway_give($a['who'], -$n);
        $s['lost'] += $n;
    }
}

/* ---- what comes of it ---- */

/** One thing that comes of those who feel something already, the kinds of it by turns. Whether anything did. */
function god_ripple_comes(array $a, array &$s, array $x, string $mood, int $now): bool
{
    $does = [god_ripple_joins(...), god_ripple_rival(...), god_ripple_note(...), god_ripple_turns(...), god_ripple_houses(...), god_ripple_crowd(...)];
    for ($i = 0; $i < count($does); $i++) {
        $did = $does[(intdiv($s['n'], 2) + $i) % count($does)]($a, $s, $x, $mood, $now);
        if ($did !== null) {
            return $did;                                                 // null: there was nothing of that sort to do, and nothing was asked of the database
        }
    }
    return false;
}

/** The first of the hearts that will do, those who feel it most first. */
function god_ripple_heart(array $x, callable $fit): ?array
{
    $all = array_filter($x['hearts'], fn (array $h): bool => $h['state'] === 1 && $fit($h));
    usort($all, fn (array $p, array $q): int => abs($q['warmth']) <=> abs($p['warmth']) ?: $p['heart'] <=> $q['heart']);
    return $all[0] ?? null;
}

/** A follower with no gang takes a chair in theirs, by the rules resident_club_join() goes by: two are left for players, and the level has to do. */
function god_ripple_joins(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    global $db;
    [$most, $far] = MCC_GOD_HEARTS_JOIN;
    if (!$x['chair'] || $s['joined'] >= $most) {
        return null;
    }
    $least = max($x['least'], (int)(resident_charter((string)$x['charter'])[4] ?? 0));
    $fit = fn (array $h): bool => $h['kind'] === 'follow' && $h['gang'] === 0 && $h['rival'] !== $x['userid'] && $h['level'] >= $least && abs($h['level'] - ($x['near'] ?: $x['level'])) <= $far;
    $ids = array_column(array_filter($x['hearts'], fn (array $h): bool => $h['state'] === 1 && $fit($h)), 'heart');
    $may = $ids ? array_diff_key(string_free($ids), string_busy($ids)) : [];         // it may be another city they would live in: not whom a player lodges or employs, nor whom one is fighting
    $h = god_ripple_heart($x, fn (array $h): bool => isset($may[$h['heart']]) && $fit($h));
    if ($h === null) {
        return null;
    }
    $gang = resident_plain(gang_plain((string)$x['gangNAME']));
    if ($x['members'] >= $x['gangCAPACITY'] - MCC_RESIDENT_GANG_KEEP) {
        if ($s['full'] > 0) {
            return null;
        }
        $s['full'] = 1;
        god_ripple_says($a, $now, 'gang', 'full', ['who' => $x['name'], 'them' => $h['name'], 'gang' => $gang], $h['heart']);
        return true;
    }
    $did = god_ripple_try(function () use ($db, $h, $x, $now): bool {
        $u = $db->row('SELECT * FROM `users` WHERE `userid` = ? AND `user_level` = 0 FOR UPDATE', [$h['heart']]);
        $g = $db->row('SELECT * FROM `gangs` WHERE `gangID` = ? FOR UPDATE', [$x['gang']]);
        $c = resident_club($h['heart']);
        if ($u === null || $g === null || (int)$u['gang'] !== 0 || (int)$g['gangPRESIDENT'] !== $x['userid'] || $c['was'] === $x['gang'] || $c['rest'] > $now || (int)$db->value('SELECT COUNT(*) FROM `users` WHERE `gang` = ?', [$x['gang']], 0) >= (int)$g['gangCAPACITY'] - MCC_RESIDENT_GANG_KEEP) {
            return false;
        }
        resident_as($u, function () use ($db, $g, $h, $x): void {
            crew_seat($g, $h['heart']);
            $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$x['gang_city'], $h['heart']]);
            resident_hands_moved($h['heart']);
            $db->exec('UPDATE `v4_resident_gangs` SET `members` = `members` + 1 WHERE `gang` = ?', [$x['gang']]);
            resident_club_set($h['heart'], ['paid' => 0]);
            gang_log($x['gang'], gang_player_link($h['heart'], $h['username']) . ' was taken in.');
        });
        return true;
    });
    if ($did) {
        $s['joined']++;
        god_ripple_says($a, $now, 'gang', 'joined', ['who' => $x['name'], 'them' => $h['name'], 'gang' => $gang], $h['heart']);
    }
    return $did;
}

/** One who cannot bear them, and had nobody in particular to dislike, has now. The street does the rest (resident_street()). Neither of them is somebody a player is counting on, and it is not between two presidents when a player would be in the war that comes of it. */
function god_ripple_rival(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    global $db;
    $fit = fn (array $h): bool => $h['state'] === 1 && $h['kind'] === 'envy' && $h['rival'] === 0 && $h['act'] === $a['id'] && !in_array($h['heart'], $s['not'] ?? [], true);
    $ids = $s['rivals'] >= MCC_GOD_HEARTS_RIVALS ? [] : array_column(array_filter($x['hearts'], $fit), 'heart');
    if (!$ids) {
        return null;
    }
    if (god_counted_on([$x['userid']]) !== null) {
        $s['rivals'] = MCC_GOD_HEARTS_RIVALS;
        return false;
    }
    $h = god_ripple_heart($x, $fit);
    if (god_counted_on([$h['heart']]) !== null || god_war_risk($x['userid'], $h['heart'])) {
        $s['not'] = [...$s['not'] ?? [], $h['heart']];                   // somebody else, another time
        return false;
    }
    $did = god_ripple_try(fn (): bool => $db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ? AND `rival` = 0 AND `state` = 1', [$x['userid'], $h['heart']]) === 1);
    if ($did) {
        $s['rivals']++;
        god_ripple_says($a, $now, 'rival', 'rival', ['who' => $x['name'], 'them' => $h['name']], $h['heart']);
    }
    return $did;
}

/** Something of it is written down in a life: of one of the family, or of theirs, when it is their own week that was bad. It is what they did, and nobody asks why. */
function god_ripple_note(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    $way = god_mood_way($mood);
    if ($way === 0 || $s['notes'] >= MCC_GOD_HEARTS_NOTES) {
        return null;
    }
    $done = $s['noted'] ?? [];
    $true = array_filter($x['hearts'], fn (array $h): bool => $h['kind'] === 'follow' && $h['act'] === $a['id'] && $h['state'] === 1);
    if ($way < 0 && count($true) >= 2 && !in_array($a['who'], $done, true)) {
        $names = god_ripple_names(array_slice(array_column($true, 'name'), 0, 3));
        life_note($a['who'], 'picked', god_line('ripples', 'life_true', "{$a['id']}/true", ['them' => $names]), (int)array_values($true)[0]['heart'], 0, $now);
        $s['noted'] = [...$done, $a['who']];
        $s['notes']++;
        god_ripple_says($a, $now, 'family', 'true', ['who' => $x['name'], 'them' => $names]);
        return true;
    }
    $kin = [$x['spouse'], $x['heir']];
    $h = god_ripple_heart($x, fn (array $h): bool => $h['kind'] === 'recall' && $h['act'] === $a['id'] && abs($h['warmth']) >= 2 && !in_array($h['heart'], $done, true) && (in_array($h['heart'], $kin, true) || ($x['house'] > 0 && $h['house'] === $x['house'])));
    if ($h === null) {
        return null;
    }
    $key = ($h['warmth'] > 0 ? 'near_' : 'far_') . ($way > 0 ? 'good' : 'bad');
    life_note($h['heart'], $h['warmth'] > 0 ? 'picked' : 'feud', god_line('ripples', "life_{$key}", "{$a['id']}/{$h['heart']}", ['who' => $x['name']]), $a['who'], 0, $now);
    $s['noted'] = [...$done, $h['heart']];
    $s['notes']++;
    god_ripple_says($a, $now, 'family', "noted_{$key}", ['who' => $x['name'], 'them' => $h['name']], $h['heart']);
    return true;
}

/** Those of an earlier story think again: followers who draw back when the luck turns, and somebody who comes round. */
function god_ripple_turns(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    global $db;
    if ($mood === 'still' || $s['turns'] >= MCC_GOD_HEARTS_TURNS) {
        return null;
    }
    $to = ['back' => [], 'over' => []];
    foreach ($x['hearts'] as $id => $h) {
        $lean = $h['rival'] === $x['userid'] ? -6 : MCC_GOD_LEANS[$mood][$h['temper']] ?? 0;
        if ($h['act'] !== $a['id'] && $h['state'] === 1 && (($h['kind'] === 'follow' && $lean < 0) || ($h['kind'] === 'envy' && $lean > 1))) {
            $to[$h['kind'] === 'follow' ? 'back' : 'over'][$id] = $h['name'];
        }
    }
    $which = count($to['back']) >= count($to['over']) ? 'back' : 'over';
    $them = array_slice($to[$which], 0, min(MCC_GOD_HEARTS_ONCE, MCC_GOD_HEARTS_TURNS - $s['turns']), true);
    if (!$them) {
        return null;
    }
    $bad = god_mood_way($mood) < 0;
    [$kind, $warm] = $which === 'over' ? ['follow', 2] : ($bad ? ['recall', -2] : ['envy', -2]);
    $have = array_count_values(array_column($x['hearts'], 'kind'))[$kind] ?? 0;
    $them = array_slice($them, 0, max(0, MCC_GOD_HEARTS[$kind] - $have), true);
    if (!$them) {
        return null;
    }
    $db->exec('UPDATE `v4_god_hearts` SET `kind` = ?, `warmth` = ?, `act` = ?, `at` = ? WHERE `who` = ? AND `heart` IN (' . implode(', ', array_keys($them)) . ')', [$kind, $warm, $a['id'], $now, $a['who']]);
    $s['turns'] += count($them);
    god_ripple_says($a, $now, $which === 'over' ? 'follow' : 'drift', $which . ($bad ? '_bad' : '_good'), ['who' => $x['name'], 'them' => god_ripple_names(array_values($them))], (int)array_key_first($them), count($them));
    if ($which === 'back' && $bad && ($n = min(count($them), MCC_GOD_HEARTS_SWAY[1] - $s['lost'])) > 0 && god_counted_on([$a['who']]) === null) {
        sway_give($a['who'], -$n);
        $s['lost'] += $n;
    }
    return true;
}

/**
 * The head of a house has been through something, and that is a matter between houses. Somebody of another who is glad of it, or cannot bear it, can start what the houses would start by themselves: great_fall_out() has
 * the same rule for it, two of about the same standing in one city, and nothing between them. Or a feud that has gone cold is let lie. Tried once, or twice when there was nobody.
 */
function god_ripple_houses(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    if ($s['house'] >= 2 || $mood === 'still' || $x['house'] === 0 || $x['head'] !== $x['userid']) {
        return null;
    }
    $h = god_ripple_heart($x, fn (array $h): bool => $h['kind'] === 'envy' && $h['house'] > 0 && $h['house'] !== $x['house']);
    if ($h === null && $s['house'] > 0) {
        return null;
    }
    $s['house']++;
    if ($h !== null) {
        $did = god_ripple_try(function () use ($a, $x, $h): bool {
            [$min, $gap] = MCC_GREAT_EVEN;
            [$mine, $their] = [great_get($x['house']), great_get($h['house'])];
            return $mine !== null && $their !== null && (int)$mine['ended'] === 0 && (int)$their['ended'] === 0 && (int)$mine['city'] === (int)$their['city'] && min((int)$mine['standing'], (int)$their['standing']) >= $min && abs((int)$mine['standing'] - (int)$their['standing']) <= $gap
                && great_may_fall_out($x['house'], $h['house']) && !god_war_risk($a['who'], $h['heart']) && great_feud($mine, $their, 'first', $a['who'], $h['heart']);
        });
        if ($did) {
            $s['house'] = 2;
            god_ripple_says($a, $now, 'house', 'house_cold', ['who' => $x['name'], 'them' => $h['name'], 'house' => great_name((string)$x['house_name'])], $h['heart']);
        }
        return $did;
    }
    [$cold, $few] = MCC_GOD_HEARTS_PEACE;
    foreach ($mood === 'feud' ? [] : great_ties($x['house']) as $t) {
        if ($t['kind'] !== 'feud' || $t['at'] > $now - $cold || $t['won'] + $t['lost'] > $few) {
            continue;
        }
        $names = [great_name((string)$x['house_name']), great_name($t['name'])];
        $did = god_ripple_try(function () use ($a, $x, $t, $now, $names): bool {
            great_peace($x['house'], $t['house']);
            life_note($a['who'], 'house', "let the feud with {$names[1]} lie", $t['head'], $x['house'], $now);
            life_note($t['head'], 'house', "let the feud with {$names[0]} lie", $a['who'], $t['house'], $now);
            return true;
        });
        if ($did) {
            $s['house'] = 2;
            god_ripple_says($a, $now, 'house', 'house_warm', ['who' => $x['name'], 'house' => $names[0], 'theirs' => $names[1]], $t['head']);
        }
        return $did;
    }
    return false;
}

/** Enough people about somebody for the city to remark on it: one line on the record, once, and only for something good. */
function god_ripple_crowd(array $a, array &$s, array $x, string $mood, int $now): ?bool
{
    if ($s['crowd'] > 0 || !in_array($mood, ['good', 'up'], true)) {
        return null;
    }
    $all = array_values(array_filter($x['hearts'], fn (array $h): bool => $h['kind'] === 'follow' && $h['state'] === 1));
    if (count($all) < MCC_GOD_HEARTS_CROWD) {
        return null;
    }
    $s['crowd'] = 1;
    usort($all, fn (array $p, array $q): int => $q['warmth'] <=> $p['warmth'] ?: $p['heart'] <=> $q['heart']);
    power_note('city', 'following', god_line('ripples', 'crowd', "{$a['id']}/crowd", ['who' => $x['username'], 'one' => $all[0]['username'], 'two' => $all[1]['username'], 'n' => count($all)]), ['weight' => 2, 'city' => $x['location'], 'who' => $a['who'], 'other' => $all[0]['heart']]);
    god_ripple_says($a, $now, 'crowd', 'crowd_beat', ['who' => $x['name'], 'n' => count($all)]);
    return true;
}

/* ---- for the room ---- */

/** Who feels something about this one, the strongest first: rows of id, name, kind (follow, envy, recall), warmth (below nothing: against them), act and at. One query. */
function god_hearts(int $id, int $most = 24): array
{
    global $db;
    return array_map(fn (array $h): array => ['id' => (int)$h['heart'], 'name' => resident_plain((string)$h['username']), 'kind' => (string)$h['kind'], 'warmth' => (int)$h['warmth'], 'act' => (int)$h['act'], 'at' => (int)$h['at']],
        $db->all('SELECT `h`.*, `u`.`username` FROM `v4_god_hearts` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`heart` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `h`.`heart` AND `r`.`state` = 1 WHERE `h`.`who` = ? ORDER BY ABS(`h`.`warmth`) DESC, `h`.`at` DESC, `h`.`heart` LIMIT ' . max(1, $most), [$id]));
}

/** Two of god_picture() side by side: rows of label, was, now and way (up, down, same, new), all plain text. What neither has is left out, and so is everything when one of them is empty. Nothing is asked of the database. */
function god_before_after(array $was, array $now): array
{
    if (!$was || !$now) {
        return [];
    }
    $has = fn (string ...$ks): bool => (bool)array_filter($ks, fn (string $k): bool => isset($was[$k]) && isset($now[$k]));
    $rows = [];
    $num = function (string $label, callable $of, callable $say, string ...$ks) use (&$rows, $has, $was, $now): void {
        if ($has(...$ks)) {
            [$a, $b] = [$of($was), $of($now)];
            $rows[] = ['label' => $label, 'was' => $say($a), 'now' => $say($b), 'way' => $b > $a ? 'up' : ($b < $a ? 'down' : 'same')];
        }
    };
    // a word for each, and how good it is when that is not only a matter of having one
    $word = function (string $label, string $none, callable $of, callable $rank, string ...$ks) use (&$rows, $has, $was, $now): void {
        if ($has(...$ks) && ([$a, $b] = [(string)$of($was), (string)$of($now)]) !== ['', '']) {
            [$ra, $rb] = [$a === '' ? 0 : $rank($was), $b === '' ? 0 : $rank($now)];
            $rows[] = ['label' => $label, 'was' => $a === '' ? $none : $a, 'now' => $b === '' ? $none : $b, 'way' => $a === $b ? 'same' : ($a === '' ? 'new' : ($rb > $ra ? 'up' : ($rb < $ra ? 'down' : 'new')))];
        }
    };
    $get = fn (string $k): callable => fn (array $p): int => (int)($p[$k] ?? 0);
    $text = fn (string $k): callable => fn (array $p): string => trim((string)($p[$k] ?? ''));
    $plain = fn (int $n): string => number_format($n);
    $one = fn (array $p): int => 1;
    $num('Money', fn (array $p): int => (int)($p['money'] ?? 0) + (int)($p['saved'] ?? 0), fn (int $n): string => money_formatter($n), 'money', 'saved');
    $num('Level', $get('level'), $plain, 'level');
    $num('Clout', $get('clout'), $plain, 'clout');
    $word('Gang', 'None', fn (array $p): string => ($p['gang_name'] ?? '') === '' ? '' : resident_plain((string)$p['gang_name']) . (empty($p['chair']) ? '' : ', in the chair'), fn (array $p): int => empty($p['chair']) ? 1 : 2, 'gang_name');
    $word('Companies', 'None', fn (array $p): string => implode(', ', array_map(fn (array $f): string => resident_plain((string)($f['name'] ?? '')), array_slice((array)($p['firms'] ?? []), 0, 3))) . (count((array)($p['firms'] ?? [])) > 3 ? ' and more' : ''), fn (array $p): int => count((array)($p['firms'] ?? [])), 'firms');
    $word('Job', 'None', fn (array $p): string => resident_plain((string)($p['job_name'] ?? '')), $one, 'job_name');
    $word('City Hall', 'Nothing', fn (array $p): string => ($p['don_name'] ?? '') === '' ? '' : "Don of {$p['don_name']}", $one, 'don_name');
    $word('Family', 'None', fn (array $p): string => ($p['house_name'] ?? '') === '' ? '' : (empty($p['heads']) ? '' : 'Head of ') . great_name((string)$p['house_name']), fn (array $p): int => empty($p['heads']) ? 1 : 2, 'house_name');
    $word('Married to', 'Nobody', $text('spouse_name'), $one, 'spouse_name');
    $word('Rival', 'Nobody', $text('rival_name'), $one, 'rival_name');
    $word('Dream', 'None', function (array $p): string {
        $d = resident_words()['ambitions'][$p['ambition'] ?? ''] ?? null;
        return $d === null ? '' : ucfirst(preg_replace('/^wants /', '', $d[0])) . (isset($p['got'], $p['goal']) ? ': ' . number_format((int)$p['got']) . ' of ' . number_format((int)$p['goal']) . " {$d[1]}" : '');
    }, fn (array $p): int => ($p['ambition'] ?? '') === ($was['ambition'] ?? '') ? (int)($p['got'] ?? 0) : 0, 'ambition');
    $word('City', 'Nowhere', fn (array $p): string => ($p['city_name'] ?? '') === '' ? '' : $p['city_name'] . ((int)($p['hospital'] ?? 0) > 0 ? ', in hospital' : ((int)($p['jail'] ?? 0) > 0 ? ', in a cell' : '')), fn (array $p): int => (int)($p['hospital'] ?? 0) > 0 || (int)($p['jail'] ?? 0) > 0 ? 1 : 2, 'city_name');
    $num('Followers', $get('followers'), $plain, 'followers');
    $num('People who envy them', $get('envy'), $plain, 'envy');
    $num('Fights won', $get('wins'), $plain, 'wins');
    return $rows;
}

/** A story in a few sentences: what is different, who is with them and who is not. Plain text, nothing in it that the two pictures do not say. $a: the act's row. Nothing is asked of the database. */
function god_what_came(array $a, array $was, array $now): string
{
    $name = (string)($now['name'] ?? $was['name'] ?? 'They');
    $say = fn (string $key, array $with = []): string => ucfirst(god_line('ripples', $key, (int)($a['id'] ?? 0) . "/{$key}", $with + ['who' => $name]));
    if (!$was || !$now) {
        return $say(($a['how'] ?? '') === 'gone' ? 'end_gone' : 'end_unknown');
    }
    $d = array_column(god_before_after($was, $now), null, 'label');
    $moved = fn (string $k): string => ($d[$k]['way'] ?? 'same');
    $up = $down = [];
    [$lw, $ln] = [(int)($was['level'] ?? 0), (int)($now['level'] ?? 0)];
    $ln === $lw || ($ln > $lw ? $up[] = "went from level {$lw} to {$ln}" : $down[] = "went from level {$lw} to {$ln}");
    if (isset($d['Money']) && $moved('Money') !== 'same') {
        $n = (int)($now['money'] ?? 0) + (int)($now['saved'] ?? 0) - (int)($was['money'] ?? 0) - (int)($was['saved'] ?? 0);
        $n > 0 ? $up[] = 'is ' . money_formatter($n) . ' better off' : $down[] = 'is ' . money_formatter(-$n) . ' worse off';
    }
    if ($moved('Gang') !== 'same') {
        [$gw, $gn] = [resident_plain((string)($was['gang_name'] ?? '')), resident_plain((string)($now['gang_name'] ?? ''))];
        match (true) {
            !empty($now['chair']) => $up[] = "runs {$gn}",
            $gn === '' => $down[] = "is out of {$gw}",
            $gn === $gw => $down[] = "no longer runs {$gn}",
            default => $up[] = "is in {$gn} now",
        };
    }
    $firms = fn (array $p): array => array_column(array_filter((array)($p['firms'] ?? []), fn (array $f): bool => isset($f['id'], $f['name'])), 'name', 'id');
    foreach (array_diff_key($firms($now), $firms($was)) as $f) {
        $up[] = 'owns ' . resident_plain((string)$f);
    }
    foreach (array_diff_key($firms($was), $firms($now)) as $f) {
        $down[] = 'does not own ' . resident_plain((string)$f) . ' any more';
    }
    if ($moved('City Hall') !== 'same') {
        ($now['don_name'] ?? '') !== '' ? $up[] = "is Don of {$now['don_name']}" : $down[] = "is Don of {$was['don_name']} no longer";
    }
    if ($moved('Married to') !== 'same') {
        ($now['spouse_name'] ?? '') !== '' ? $up[] = "is married to {$now['spouse_name']}" : $down[] = "is not married to {$was['spouse_name']} any more";
    }
    $out = [];
    foreach ([$up, $down] as $i => $list) {
        if ($list) {
            $out[] = ($i === 1 && $up ? 'On the other side of the book, ' : '') . "{$name} " . god_ripple_names(array_slice($list, 0, 4)) . '.';
        }
    }
    $out = $out ?: [$say('end_same')];
    [$f, $e] = [(int)($now['followers'] ?? 0) - (int)($was['followers'] ?? 0), (int)($now['envy'] ?? 0) - (int)($was['envy'] ?? 0)];
    $people = fn (int $n): string => $n === 1 ? 'one person' : number_format($n) . ' people';
    if ($f !== 0 || $e !== 0) {
        $out[] = match (true) {
            $f > 0 && $e > 0 => $say('end_both', ['n' => $people($f), 'm' => $people($e)]),
            $f > 0 => $say('end_follow', ['n' => $people($f)]),
            $f < 0 => $say('end_left', ['n' => $people(-$f)]),
            $e > 0 => $say('end_envy', ['m' => $people($e)]),
            default => $say('end_ease', ['m' => $people(-$e)]),
        };
    }
    if (($now['rival_name'] ?? '') !== '' && $moved('Rival') !== 'same') {
        $out[] = $say('end_rival', ['them' => $now['rival_name']]);
    }
    if (($now['house_name'] ?? '') !== '' && $moved('Family') !== 'same') {
        $out[] = $say('end_house', ['house' => great_name((string)$now['house_name'])]);
    } elseif (isset($was['fame'], $now['fame']) && ($now['house_name'] ?? '') !== '' && $was['fame'] !== $now['fame']) {
        $out[] = $say($now['fame'] > $was['fame'] ? 'end_fame_up' : 'end_fame_down', ['house' => great_name((string)$now['house_name'])]);
    }
    ($a['how'] ?? '') === 'stop' && $out[] = $say('end_stop');
    return implode(' ', $out);
}
