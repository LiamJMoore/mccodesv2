<?php
declare(strict_types=1);

/**
 * LMCodes: what residents pray for, and what comes of it. The desk of whoever they pray to is staff_faith.php, and every word is in engine/faith/prayers.php.
 *
 * A PRAYER (v4_prayers) is about something that is so in the tables at that moment, or it is not said: a debt that is owed, somebody who is in a hospital bed, a company that cannot pay its rent (faith_troubles()).
 * It waits for three days. One waits for each resident at the most, and nobody has another within five days. `ref` is whom or what it is about, `sum` is money where there is any.
 *
 *   `state` 0 waits, 1 was answered, 2 was refused, 3 had a sign, 4 was heard by nobody, 5 saw to itself before anybody came to it. `said`: what came of it, in plain text
 *
 * WHAT AN ANSWER DOES is the thing itself, by the functions everybody else uses: a debt is struck out, a door is unlocked, somebody has a job. faith_prayers_can() says what it will be, the page shows that and
 * nothing else, and faith_prayer_answer() does what it said, after asking it again under the locks. Then the pews talk about it.
 * A refusal costs a temper something, and here and there it makes a believer. A sign costs nothing, and two people read it two ways.
 *
 * PLAYERS. None is prayed for or prayed about, and none loses anything by an answer: a company with a player in it, a ballot with one on it and a resident with one behind them are left alone.
 * One may light a candle for a prayer (FaithPew.php), and then the street says so.
 * MONEY. An answer costs money in one case, a company, and it comes out of the old man's vault by harrow_out() like anything else that he pays for.
 *
 * Whoever answers holds the residents' lock (faith_hand()). Locks: a company, people, their savings, a chapel, the prayer, v4_believers, and v4_harrow last.
 */
/** What there is to pray about: kind => [what it is called, a picture of engine/Ui.php]. */
const MCC_PRAYERS = ['debt' => ['A debt', 'book'], 'rival' => ['A quarrel', 'swords'], 'sick' => ['A sickbed', 'heart'], 'jail' => ['A cell', 'bars'], 'job' => ['Work', 'briefcase'], 'love' => ['Love', 'gift'],
    'firm' => ['A company', 'crate'], 'hall' => ['The Hall', 'hall'], 'home' => ['Home', 'home'], 'thanks' => ['A thank you', 'sun']];
/** What can be sent instead of an answer. The words are sign_ and the key. */
const MCC_FAITH_SIGNS = ['bird' => 'A bird that says nothing', 'lamp' => 'A lamp that comes on by itself', 'coat' => 'A lost coat, returned', 'clock' => 'A clock that stops', 'umbrella' => 'An umbrella nobody left', 'bell' => 'One ring of the bell',
    'loaf' => 'A loaf on the step, still warm', 'ticket' => 'A ticket to nowhere in particular', 'spoon' => 'A spoon that falls and points', 'cat' => 'A cat that sits down in the aisle'];
const MCC_PRAYER_LASTS = 3 * 86400;        // how long one waits
const MCC_PRAYER_STOOD = 7200;             // seconds without a step, which comes every half hour at least, after which it is taken that everybody was standing still
const MCC_PRAYER_AGAIN = 5 * 86400;        // and how long before the same resident has another
const MCC_PRAYER_MOST = [60, 8];           // that wait at once: everywhere, and in one city
const MCC_PRAYER_PEWS = [40, 3600];        // whoever sits in the pews adds none to so many, nor within so many seconds of the last. The rest of the room is for what comes up less often
const MCC_PRAYER_OFTEN = ['rival', 'job', 'love'];         // what always comes up
const MCC_PRAYER_LEAST = 12;               // fewer than this, and faith_prayers_step() goes and listens for some
const MCC_PRAYER_BELIEF = 30;              // whoever believes less than this does not bother anybody with it
const MCC_PRAYER_ODDS = 4;                 // of so many turns in the pews, one is about something
const MCC_PRAYER_BED = 10;                 // minutes in a bed or a cell that are worth a prayer
const MCC_PRAYER_DEBT = 100;
const MCC_PRAYER_PEG = [5, 10];            // from this much clout somebody can be taken down a peg, and what the peg is worth
const MCC_PRAYER_HALL = 12;                // the clout of a good crowd
const MCC_PRAYER_REFUSED = ['hot' => -15, 'proud' => -12, 'sly' => -8, 'kind' => 3, 'cold' => 4, 'nervy' => 6];     // what being told no does to a belief
const MCC_PRAYER_LEAVES = 35;              // whoever believes less than this after a refusal may get up and go

/** The lines of engine/faith/prayers.php. */
function faith_prayer_words(): array
{
    static $all = null;
    return $all ??= require dirname(__DIR__) . '/faith/prayers.php';
}

/* ---- what is so ---- */

/** Residents who are here, by number, with all that a prayer can be about on one row. Whoever is not here, or is a player, is not in it. One query, by key. */
function faith_prayer_people(array $ids, int $now): array
{
    global $db;
    $in = implode(', ', array_unique(array_filter(array_map('intval', $ids))));
    if ($in === '') {
        return [];
    }
    $out = [];
    foreach ($db->all("SELECT `u`.`userid`, `u`.`username`, `u`.`gender`, `u`.`level`, `u`.`hospital`, `u`.`jail`, `u`.`gang`, `u`.`location`, `r`.`home`, `r`.`trade`, `r`.`temper`, `r`.`rival`, `l`.`last`, `l`.`sweet`, `l`.`spouse`, `l`.`warmth`, `l`.`parent`, `l`.`heir`, `l`.`house`, `l`.`gone`,
        `p`.`due`, `p`.`state` AS `pays`, `s`.`clout`, `h`.`firm` AS `hand`, `fs`.`firm` AS `staff`, `b`.`faith`, `b`.`chapel`, `b`.`belief`, `t`.`cityminlevel` AS `from`,
        (SELECT `o`.`id` FROM `v4_firms` AS `o` WHERE `o`.`owner` = `u`.`userid` LIMIT 1) AS `owns`, (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangID` = `u`.`gang` AND `g`.`gangPRESIDENT` = `u`.`userid`) AS `boss`,
        EXISTS (SELECT 1 FROM `v4_hall_terms` AS `ht` WHERE `ht`.`userid` = `u`.`userid` AND `ht`.`closed` = 0) AS `don`, EXISTS (SELECT 1 FROM `v4_king_patrons` AS `k` WHERE `k`.`climber` = `u`.`userid`) AS `backed`,
        (EXISTS (SELECT 1 FROM `v3_travel` AS `tr` WHERE `tr`.`userid` = `u`.`userid`) OR EXISTS (SELECT 1 FROM `v4_fights` AS `fi` WHERE `fi`.`defender` = `u`.`userid` AND `fi`.`ended` = 0 AND `fi`.`state` IN ('on', 'won') AND `fi`.`acted` > ?)) AS `busy`,
        (" . MCC_STRING_FREE . ") AS `free`, (" . faith_settled_sql() . ") AS `settled`, (SELECT `c`.`city` FROM `v4_hall_candidates` AS `c` WHERE `c`.`userid` = `u`.`userid` AND `c`.`week` IN (" . faith_ballots($now) . ") ORDER BY `c`.`week` DESC LIMIT 1) AS `stands`, " . faith_against_sql('`u`.`userid`', $now) . " AS `against`
        FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` AND `r`.`state` = 1 LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` LEFT JOIN `v4_harrow_payers` AS `p` ON `p`.`kind` = 'man' AND `p`.`id` = `u`.`userid`
        LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `u`.`userid` LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `u`.`userid` LEFT JOIN `v4_firm_staff` AS `fs` ON `fs`.`userid` = `u`.`userid` LEFT JOIN `v4_believers` AS `b` ON `b`.`userid` = `u`.`userid`
        LEFT JOIN `cities` AS `t` ON `t`.`cityid` = `r`.`home` WHERE `u`.`userid` IN ({$in}) AND `u`.`user_level` = 0", [$now - MCC_FIGHT_IDLE]) as $u) {
        foreach ($u as $k => $v) {
            $u[$k] = in_array($k, ['username', 'gender', 'trade', 'temper', 'last', 'pays'], true) ? (string)$v : (int)$v;
        }
        $u['name'] = resident_plain($u['username']);
        $out[$u['userid']] = $u;
    }
    return $out;
}

/** Companies, by number, with who is on the payroll (`n`), what is owed to people and whether a player is in it (`peopled`): these ones, those of these owners, and every one of the residents' own in these cities. One query, or none. */
function faith_prayer_firms(array $ids, array $owners = [], array $cities = []): array
{
    global $db;
    $of = [];
    foreach (['`id` IN (%s)' => $ids, '`owner` IN (%s)' => $owners, "`npc` = 1 AND `state` = 'open' AND `city` IN (%s)" => $cities] as $where => $list) {
        if ($list = array_unique(array_filter(array_map('intval', $list)))) {
            $of[] = 'SELECT `id` FROM `v4_firms` WHERE ' . sprintf($where, implode(', ', $list));
        }
    }
    if (!$of) {
        return [];
    }
    $player = fn (string $t): string => "EXISTS (SELECT 1 FROM `{$t}` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` AND `u`.`user_level` <> 0 WHERE `s`.`firm` = `f`.`id`)";
    $out = [];
    foreach ($db->all('SELECT `f`.*, (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `n`, (SELECT COALESCE(SUM(`w`.`wage`), 0) FROM `v4_firm_staff` AS `w` WHERE `w`.`firm` = `f`.`id`) AS `wages`,
        (SELECT COALESCE(SUM(`o`.`amount`), 0) FROM `v4_firm_owed` AS `o` WHERE `o`.`firm` = `f`.`id`) AS `behind`, (' . implode(' OR ', array_map($player, ['v4_firm_staff', 'v4_firm_owed', 'v4_firm_asks'])) . ') AS `peopled`
        FROM (' . implode(' UNION ', $of) . ') AS `x` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `x`.`id`') as $f) {
        if (isset(MCC_FIRMS[$f['kind']])) {
            $out[(int)$f['id']] = firm_unpack($f);
        }
    }
    return $out;
}

/** What a company of theirs is short of, in dollars, or 0: also when it is not theirs alone, or has given notice. */
function faith_firm_short(?array $f, int $owner): int
{
    if ($f === null || $f['owner'] !== $owner || $f['npc'] !== 1 || $f['state'] !== 'open' || $f['peopled'] || !empty($f['st']['down'])) {
        return 0;
    }
    $most = harrow_firm_needs($f, $f['wages'], $f['behind'])['most'] ?? 0;
    return $most >= MCC_HARROW_SPEND_LEAST ? $most : 0;
}

/** Who in their city would take somebody on: a company of residents alone, with room, that is neither theirs nor the enemy's. The same one for the same person and the same list. */
function faith_job_at(array $firms, array $me): ?array
{
    $fit = array_values(array_filter($firms, fn (array $f): bool => $f['city'] === $me['home'] && $f['npc'] === 1 && $f['state'] === 'open' && !$f['peopled'] && empty($f['st']['down']) && $f['owner'] !== $me['userid'] && ($me['rival'] === 0 || $f['owner'] !== $me['rival'])
        && isset(MCC_HANDS[$f['kind']]) && $f['n'] < resident_hands_full($f['kind'], $f['size']) && !econ_striking($f)));
    return $fit ? $fit[faith_pick("job/{$me['userid']}", count($fit))] : null;
}

/** Whether somebody has nothing to do all day: on no payroll, in no gang and in no chair. */
function faith_idle(array $u): bool
{
    return $u['hand'] + $u['staff'] + $u['owns'] + $u['gang'] + $u['boss'] + $u['don'] === 0;
}

/** Whether there is water in a city now. */
function faith_flooded(int $city, int $now): bool
{
    foreach (strings_on() as $s) {
        if ($s['kind'] === 'flood' && $s['city'] === $city && !in_array(string_flood_water($s, $now), ['gone', 'falling'], true)) {
            return true;
        }
    }
    return false;
}

/** Whom somebody is to them: spouse, sweet, parent, heir, or ''. */
function faith_kin(array $me, int $who): string
{
    foreach (['spouse', 'sweet', 'parent', 'heir'] as $k) {
        if ($who > 0 && $me[$k] === $who) {
            return $k;
        }
    }
    return '';
}

/** Everything somebody has to pray about now: lists of [kind, ref, sum]. $all: them and whoever is anything to them (faith_prayer_people()). $firms: their own. $glad: whether something has gone right lately, and then ['ref']. No query but strings_on(). */
function faith_troubles(array $me, array $all, array $firms, int $now): array
{
    $out = [];
    $them = fn (int $id): ?array => $id > 0 && $id !== $me['userid'] ? $all[$id] ?? null : null;
    if ($me['due'] >= MCC_PRAYER_DEBT) {
        $out[] = ['debt', 0, $me['due']];
    }
    if ($them($me['rival']) !== null) {
        $out[] = ['rival', $me['rival'], 0];
    }
    if ($me['hospital'] >= MCC_PRAYER_BED) {
        $out[] = ['sick', $me['userid'], 0];
    }
    foreach (['sick' => 'hospital', 'jail' => 'jail'] as $kind => $where) {
        foreach (['spouse', 'heir', 'parent', 'sweet'] as $k) {
            if (($them($me[$k])[$where] ?? 0) >= MCC_PRAYER_BED) {
                $out[] = [$kind, $me[$k], 0];
                break;
            }
        }
    }
    if (faith_idle($me) && $me['jail'] + $me['hospital'] === 0) {
        $out[] = ['job', 0, 0];
    }
    $dear = $them($me['sweet']);
    if ($dear !== null && $me['spouse'] === 0 && $dear['spouse'] === 0 && $dear['sweet'] === $me['userid']) {
        $out[] = ['love', $me['sweet'], 0];
    }
    foreach ($firms as $f) {
        if (($short = faith_firm_short($f, $me['userid'])) > 0) {
            $out[] = ['firm', $f['id'], $short];
            break;
        }
    }
    if ($me['stands'] > 0) {
        $out[] = ['hall', $me['stands'], 0];
    }
    if ($them($me['spouse']) !== null && $them($me['spouse'])['home'] !== $me['home']) {
        $out[] = ['home', $me['spouse'], 0];
    } elseif (faith_flooded($me['home'], $now)) {
        $out[] = ['home', 0, 0];
    }
    return $out;
}

/** Whether what a prayer is about is still so. $all and $firms: whom and what it is about, from the two above. */
function faith_still(array $p, array $all, array $firms, int $now): bool
{
    $me = $all[(int)$p['userid']] ?? null;
    if ($me === null) {
        return false;
    }
    $ref = (int)$p['ref'];
    $them = $all[$ref] ?? null;
    return match ((string)$p['kind']) {
        'debt' => $me['due'] > 0,
        'rival' => $them !== null && $me['rival'] === $ref,
        'sick' => $them !== null && $them['hospital'] > 0,
        'jail' => $them !== null && $them['jail'] > 0,
        'job' => faith_idle($me),
        'love' => $them !== null && $me['spouse'] === 0 && $them['spouse'] === 0 && $me['sweet'] === $ref,
        'firm' => faith_firm_short($firms[$ref] ?? null, $me['userid']) > 0,
        'hall' => $me['stands'] === $ref && $ref > 0,
        'home' => $ref > 0 ? $them !== null && $me['spouse'] === $ref && $them['home'] !== $me['home'] : faith_flooded($me['home'], $now),
        'thanks' => true,
        default => false,
    };
}

/** Everybody and every company that these prayers are about: [people, companies]. Two queries. */
function faith_prayers_know(array $prayers, int $now): array
{
    $who = $firms = $cities = [];
    foreach ($prayers as $p) {
        $who[] = $p['userid'];
        match ((string)$p['kind']) {
            'rival', 'sick', 'jail', 'love', 'home' => $who[] = $p['ref'],
            'firm' => $firms[] = $p['ref'],
            'job' => $cities[] = $p['city'],
            default => null,
        };
    }
    return [faith_prayer_people($who, $now), faith_prayer_firms($firms, [], $cities)];
}

/** Whether what one prayer is about is still so. */
function faith_prayer_true(array $p, ?int $now = null): bool
{
    $now ??= time();
    return faith_still($p, ...[...faith_prayers_know([$p], $now), $now]);
}

/** Why somebody cannot come home to whom they married just now, or null. Nobody is moved whom a player stands behind, or whom something else has moved, or to a city with trouble of its own. */
function faith_home_bar(array $them, array $me): ?string
{
    return match (true) {
        !$them['free'] || $them['backed'] || $them['busy'] || !$them['settled'] || $them['jail'] + $them['hospital'] > 0 => 'is held up there',
        !faith_idle($them) || $them['stands'] > 0 || in_array($them['userid'], array_column(faith_chapels(), 'preacher'), true) => 'has work there that cannot be left',
        $them['level'] < $me['from'] => 'is not yet known well enough to live in ' . city_name($me['home']),
        !$me['settled'] || act_trouble($me['home']) => 'would be sent straight back, things being as they are in ' . city_name($me['home']),
        default => null,
    };
}

/**
 * Why these are not to be married, by the number of the prayer: god_wed_no() (GodPairs.php) for a page of them. $couples: [prayer => [me, them]] of faith_prayer_people(). One is asked about as it is. For more than one it is the same
 * question in three queries, and five more when two families have gangs and a feud between them: then all of those wait if one of them must. Whoever does it asks god_wed_no() again under the locks.
 */
function faith_weds_no(array $couples): array
{
    global $db;
    $couples = array_filter($couples, fn (array $c): bool => $c[0]['house'] !== $c[1]['house']);
    $out = [];
    if (count($couples) < 2) {
        foreach ($couples as $id => [$me, $them]) {
            $out[$id] = god_wed_no($me['userid'], $them['userid'], false, [$me['userid'] => $me['house'], $them['userid'] => $them['house']]);
        }
        return array_filter($out);
    }
    $who = array_merge(...array_values($couples));
    $ids = implode(', ', array_unique(array_column($who, 'userid')));
    $houses = implode(', ', array_unique(array_column($who, 'house')));
    $stand = $db->all("SELECT `l`.`userid`, `l`.`house` FROM `v4_hall_candidates` AS `c` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `c`.`userid` INNER JOIN `v4_hall_candidates` AS `o` ON `o`.`week` = `c`.`week` AND `o`.`city` = `c`.`city` AND `o`.`userid` <> `c`.`userid` AND `o`.`settled` = 0
        INNER JOIN `users` AS `u` ON `u`.`userid` = `o`.`userid` LEFT JOIN `v4_king_patrons` AS `k` ON `k`.`climber` = `o`.`userid` WHERE `c`.`settled` = 0 AND (`u`.`user_level` <> 0 OR `k`.`userid` IS NOT NULL) AND (`l`.`userid` IN ({$ids}) OR (`l`.`house` > 0 AND `l`.`house` IN ({$houses})))");
    $led = $db->all('SELECT `g`.`gangID` AS `gang`, `g`.`gangPRESIDENT` AS `who`, COALESCE(`l`.`house`, 0) AS `house` FROM `gangs` AS `g` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `g`.`gangPRESIDENT` WHERE `g`.`gangPRESIDENT` > 0');
    $feuds = $led ? $db->all("SELECT 0 AS `who`, `t`.`a`, `t`.`b` FROM `v4_great_ties` AS `t` WHERE `t`.`kind` = 'feud' AND (`t`.`a` IN ({$houses}) OR `t`.`b` IN ({$houses}))
        UNION ALL SELECT `s`.`a`, `s`.`b`, `o`.`house` FROM `v4_resident_ties` AS `s` INNER JOIN `v4_lives` AS `o` ON `o`.`userid` = `s`.`b` AND `o`.`house` > 0 WHERE `s`.`kind` = 'feud' AND `s`.`a` IN ({$ids})
        UNION ALL SELECT `s`.`b`, `s`.`a`, `o`.`house` FROM `v4_resident_ties` AS `s` INNER JOIN `v4_lives` AS `o` ON `o`.`userid` = `s`.`a` AND `o`.`house` > 0 WHERE `s`.`kind` = 'feud' AND `s`.`b` IN ({$ids})") : [];
    $risk = [];
    foreach ($couples as $id => $c) {
        foreach ($stand as $s) {
            if (in_array((int)$s['userid'], [$c[0]['userid'], $c[1]['userid']], true) || ((int)$s['house'] > 0 && in_array((int)$s['house'], [$c[0]['house'], $c[1]['house']], true))) {
                $out[$id] = 'One of them, or somebody of their family, is on a ballot against a player, and a family votes for its own. Not until it is counted.';
            }
        }
        foreach ([$c, array_reverse($c)] as [$x, $y]) {
            $ours = $foes = $against = [];
            foreach ($feuds as $f) {
                [$w, $a, $b] = [(int)$f['who'], (int)$f['a'], (int)$f['b']];
                if ($w === 0 && $y['house'] > 0 && in_array($y['house'], [$a, $b], true)) {
                    $against[] = $a === $y['house'] ? $b : $a;
                } elseif ($w === $y['userid']) {
                    $against[] = $b;
                }
            }
            foreach ($led as $g) {
                $h = (int)$g['house'];
                ((int)$g['who'] === $x['userid'] || ($h > 0 && $h === $x['house'])) && $ours[] = (int)$g['gang'];
                $h > 0 && $h !== $x['house'] && in_array($h, $against, true) && $foes[] = (int)$g['gang'];
            }
            $ours && $foes && $risk[$id] = [...$risk[$id] ?? [], ...$ours, ...$foes];
        }
    }
    if ($risk && god_war_players(array_merge(...array_values($risk)))) {
        $out += array_fill_keys(array_keys($risk), 'Their families are on the wrong side of other people with gangs, and there is a player not far off. It could come to a war.');
    }
    return $out;
}

/**
 * What would come of answering each of these, for the page and again for whoever does it: by the number of the prayer ['answer' => plain words of what will happen, 'cost' => dollars out of the vault, or 0,
 * 'why' => null, or why not now, 'facts' => what is really so, 'true' => whether it still is, 'how' => what faith_prayer_does() goes by]. At most eight queries, and eight for those who want to be married, whatever there is among them and however many.
 */
function faith_prayers_can(array $prayers, ?int $now = null): array
{
    $now ??= time();
    [$all, $firms] = faith_prayers_know($prayers, $now);
    $room = $lately = $spared = null;
    $owners = [];
    foreach ($prayers as $p) {
        $p['kind'] === 'firm' && isset($firms[(int)$p['ref']]) && $owners[] = $firms[(int)$p['ref']]['owner'];
    }
    if ($owners) {
        [$room, $lately, $spared] = [harrow_spend_room(), harrow_spend_lately($now)['firm'], harrow_spared($owners)];
    }
    $weds = [];
    foreach ($prayers as $p) {
        [$me, $them] = [$all[(int)$p['userid']] ?? null, $all[(int)$p['ref']] ?? null];
        if ($p['kind'] === 'love' && $me !== null && $them !== null && life_could($me, $them)) {
            $weds[(int)$p['id']] = [$me, $them];
        }
    }
    $weds = $weds ? faith_weds_no($weds) : [];
    $out = [];
    foreach ($prayers as $p) {
        $me = $all[(int)$p['userid']] ?? null;
        $them = $all[(int)$p['ref']] ?? null;
        $c = ['answer' => '', 'cost' => 0, 'why' => null, 'facts' => '', 'true' => faith_still($p, $all, $firms, $now), 'how' => ''];
        if ($me === null) {
            $out[(int)$p['id']] = ['why' => 'They have left the city.', 'facts' => 'Whoever asked is not here any more.'] + $c;
            continue;
        }
        [$name, $who, $city] = [$me['name'], $them['name'] ?? 'somebody', city_name($me['home'])];
        if (!$c['true']) {
            $out[(int)$p['id']] = ['why' => 'It is not so any more, one way or the other. They will find out by themselves.', 'facts' => match ((string)$p['kind']) {
                'debt' => "{$name} owes the old man nothing.", 'rival' => "{$name} has no quarrel with them any more.", 'sick' => ($them === $me ? $name : ucfirst($who)) . ' is not in a hospital bed.', 'jail' => ucfirst($who) . ' is not in a cell.', 'job' => "{$name} is not out of work.",
                'love' => "{$name} is not courting them any more.", 'firm' => 'That company is not short of money, or it is no longer one that can be helped.', 'hall' => "{$name} has no poster up.", default => 'Nothing is the matter there now.' }] + $c;
            continue;
        }
        $c = match ((string)$p['kind']) {
            'debt' => ['how' => 'debt', 'facts' => "{$name} owes the old man's counter $" . number_format($me['due']) . '.', 'answer' => "The page goes missing from the old man's books. {$name} owes nothing, and he will not see that money."] + $c,
            'rival' => faith_can_rival($p, $me, $them) + $c,
            'sick' => ['how' => $them === $me ? 'sick_self' : 'sick', 'facts' => ($them === $me ? $name : "{$who}, " . faith_kin_word($me, $them, 'their') . ',') . ' has ' . faith_minutes($them['hospital']) . ' left in a hospital bed.', 'why' => $them['busy'] ? 'Somebody is standing over them at this moment. Wait until that is settled.' : null,
                'answer' => ($them === $me ? $name : $who) . ' gets up, well, and walks home.'] + $c,
            'jail' => ['how' => 'jail', 'facts' => "{$who}, " . faith_kin_word($me, $them, 'their') . ', has ' . faith_minutes($them['jail']) . ' left in a cell.', 'why' => $them['busy'] ? 'Somebody is standing over them at this moment. Wait until that is settled.' : null, 'answer' => "The lock does not hold, and {$who} is let out."] + $c,
            'job' => faith_can_job($me, faith_job_at($firms, $me)) + $c,
            'love' => life_could($me, $them) ? ['how' => 'love', 'why' => $weds[(int)$p['id']] ?? null, 'facts' => "{$name} and {$who} are walking out together, and neither has said it.", 'answer' => "{$who} says yes, and they are married the same day."] + $c
                : ['how' => 'love_warm', 'facts' => "{$name} and {$who} are walking out together. One of them is not the marrying kind, or is as good as family.", 'answer' => "There will be no wedding. {$who} will think a good deal more of {$name}."] + $c,
            'firm' => faith_can_firm($firms[(int)$p['ref']], $me, $room, $lately, $spared) + $c,
            'hall' => ['how' => 'hall', 'facts' => "{$name} is standing for Don in " . city_name($me['stands']) . ', and has ' . number_format($me['clout']) . ' clout.', 'why' => $me['against'] ? 'A player is on the same ballot, or stands behind somebody who is, and votes are not yours to give.' : null,
                'answer' => "A crowd turns up. {$name} has " . MCC_PRAYER_HALL . ' more clout when the votes are counted, if that is soon.'] + $c,
            'home' => $them === null || (int)$p['ref'] === 0 ? ['how' => 'home_flood', 'facts' => "There is water in {$city}, and {$name} lives there.", 'answer' => "The water stops on {$name}'s stairs. The flood goes on, and they will tell everybody."] + $c
                : (($bar = faith_home_bar($them, $me)) === null ? ['how' => 'home', 'facts' => "{$name} lives in {$city}, and {$who}, whom they married, in " . city_name($them['home']) . '.', 'answer' => "{$who} gives notice, gets on a train and lives in {$city} from now on."] + $c
                : ['how' => 'home_letter', 'facts' => "{$name} lives in {$city}. {$who}, whom they married, lives in " . city_name($them['home']) . " and {$bar}.", 'answer' => "{$who} cannot come yet. There will be a long letter, and they will be the fonder for it."] + $c),
            default => ['how' => 'thanks', 'facts' => "{$name} is not asking for anything.", 'answer' => 'You nod. The candles stand up straight, and they will have noticed.'] + $c,
        };
        $out[(int)$p['id']] = $c;
    }
    return $out;
}

/** The same for one. */
function faith_prayer_can(array $p, ?int $now = null): array
{
    return faith_prayers_can([$p], $now)[(int)$p['id']];
}

/** A quarrel: it ends, or whoever asked for that sees the other taken down a peg. Not if a player is behind them, or a ballot is near. */
function faith_can_rival(array $p, array $me, array $them): array
{
    $facts = "{$me['name']} cannot stand {$them['name']}, " . ($them['rival'] === $me['userid'] ? 'and the other way round.' : 'who may not have noticed.');
    if (!faith_asks_peg($p)) {
        return ['how' => 'rival', 'facts' => $facts, 'answer' => "{$them['name']} nods first, and the quarrel is over on both sides."];
    }
    $facts .= " {$them['name']} has " . number_format($them['clout']) . ' clout.';
    return $them['clout'] < MCC_PRAYER_PEG[0] || $them['backed'] || $them['stands'] > 0
        ? ['how' => 'rival_over', 'facts' => $facts, 'answer' => "{$them['name']} is not to be taken down a peg just now. They will come and say sorry instead, and the quarrel is over."]
        : ['how' => 'rival_peg', 'facts' => $facts, 'answer' => "{$them['name']} makes a fool of themselves in front of people who matter: " . min($them['clout'], MCC_PRAYER_PEG[1]) . ' clout gone.'];
}

/** Whether somebody asked for the other to be taken down a peg, and not for peace. It is in the words. */
function faith_asks_peg(array $p): bool
{
    foreach (faith_prayer_words()['rival_peg'] as $line) {
        if (str_contains((string)$p['line'], faith_longest($line))) {
            return true;
        }
    }
    return false;
}

function faith_can_job(array $me, ?array $f): array
{
    $facts = "{$me['name']} is on no payroll and in no gang.";
    return $f === null ? ['how' => 'job', 'facts' => $facts, 'why' => 'Nobody in ' . city_name($me['home']) . ' has a hook free. It would take a company of residents with room on the payroll.']
        : ['how' => 'job', 'facts' => $facts, 'answer' => resident_plain((string)$f['name']) . ' takes them on, at ' . money_formatter(faith_job_wage($f)) . ' a day out of its own till.', 'firm' => $f['id']];
}

/** What a company pays one more. */
function faith_job_wage(array $f): int
{
    return econ_hand_wage($f, (int)($f['st']['roll']['pay'] ?? 100));
}

/** A company: what it is short of, as far as the old man's vault goes today. */
function faith_can_firm(array $f, array $me, array $room, array $lately, array $spared): array
{
    $short = faith_firm_short($f, $me['userid']);
    $name = resident_plain((string)$f['name']);
    $cost = min($short, $room['most']['firm'], $room['left']);
    return ['how' => 'firm', 'cost' => $cost >= MCC_HARROW_SPEND_LEAST ? $cost : 0, 'firm' => $f['id'], 'facts' => "{$name} belongs to {$me['name']}, has " . money_formatter((int)$f['till']) . ' in the till and could use ' . money_formatter($short) . '.',
        'answer' => "The money is on the counter of {$name} in the morning, and what is owing is paid.", 'why' => match (true) {
            isset($spared[$me['userid']]) => 'They own a company with a player in it. That is left alone.',
            isset($lately[$f['id']]) => "{$name} had something from the vault only just now. Not again before " . date('l j F', $lately[$f['id']]) . '.',
            $cost < MCC_HARROW_SPEND_LEAST => 'There is not enough in the old man\'s vault that may still go out today.',
            default => null,
        }];
}

function faith_minutes(int $n): string
{
    return match (true) { $n === 1 => 'a minute', $n < 120 => "{$n} minutes", default => 'about ' . (int)round($n / 60) . ' hours' };
}

/** Whom somebody is to them, in words. $my: my, or their. */
function faith_kin_word(array $me, array $them, string $my = 'my'): string
{
    $she = $them['gender'] === 'Female';
    return match (faith_kin($me, $them['userid'])) {
        'spouse' => $my . ($she ? ' wife' : ' husband'),
        'sweet' => $my . ' sweetheart',
        'parent' => 'who brought ' . ($my === 'my' ? 'me' : 'them') . ' up',
        'heir' => $my . ' heir',
        default => $my . ' old friend',
    };
}

/* ---- the words ---- */

/** The longest piece of a line that has no name in it: what it can be known by when the names are in. */
function faith_longest(string $line): string
{
    $parts = preg_split('/\{\w+\}/', $line) ?: [''];
    usort($parts, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
    return trim($parts[0]);
}

/** One of these lines, by $seed, that nobody who is waiting has said already, or the one it falls on when they all have been. $heard: what is waiting, as it was said. */
function faith_say(array $lines, string $seed, string $heard): string
{
    $n = count($lines);
    $at = faith_pick($seed, $n);
    for ($i = 0; $i < $n; $i++) {
        $line = $lines[($at + $i) % $n];
        if (!str_contains($heard, faith_longest($line))) {
            return $line;
        }
    }
    return $lines[$at];
}

/** Put the {names} in, and a capital at the beginning of whatever begins with one. */
function faith_fill(string $line, array $with): string
{
    $line = strtr($line, array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
    return (string)preg_replace_callback('/(^|[.!?] )([a-z])/', fn (array $m): string => $m[1] . strtoupper($m[2]), $line);
}

/** What somebody says: whom they think they are talking to, what it is about, and how they leave it. Never over 255 letters: the opening goes first, and then the ending. $heard: as in faith_say(). */
function faith_prayer_line(string $kind, string $creed, array $me, ?array $them, array $with, string $seed, string $heard = ''): string
{
    $words = faith_prayer_words();
    $temper = isset($words["end_{$me['temper']}"]) ? $me['temper'] : 'kind';
    $names = explode(' ', $me['name']);
    $she = ($them['gender'] ?? '') === 'Female';
    $trade = lcfirst(explode(',', (string)(resident_words()['trades'][$me['trade']][0] ?? 'jack of all trades'))[0]);
    $with += ['who' => $them['name'] ?? '', 'he' => $she ? 'she' : 'he', 'him' => $she ? 'her' : 'him', 'his' => $she ? 'her' : 'his', 'kin' => $them !== null ? faith_kin_word($me, $them) : '', 'city' => city_name($me['home']), 'there' => $them !== null ? city_name($them['home']) : '',
        'trade' => $trade, 'last' => end($names), 'sum' => '', 'firm' => '', 'did' => ''];
    // what only that temper would say comes up more often than its share
    $own = $words["{$kind}_{$temper}"] ?? [];
    $body = faith_say([...$words[$kind], ...$own, ...$own], "body/{$seed}", $heard);
    $begin = faith_say($words["open_{$creed}"] ?? $words['open_waits'], "open/{$seed}", $heard);
    $end = faith_say($words["end_{$temper}"], "end/{$seed}", $heard);
    $say = fn (string ...$parts): string => (string)preg_replace('/\b([Aa]) (?=[aeiou])/', '$1n ', faith_fill(implode(' ', $parts), $with));
    foreach (str_starts_with($kind, 'thanks') || $kind === 'sick_self' ? [[$begin, $body], [$body]] : [[$begin, $body, $end], [$body, $end], [$body]] as $parts) {
        if (strlen($line = $say(...$parts)) <= 255) {
            return $line;
        }
    }
    return substr($line, 0, 255);
}

/** What it was about, as the street puts it after "asked": "about a debt", "for work". */
function faith_about(array $p, ?array $them, string $firm): string
{
    $key = 'about_' . $p['kind'] . ($p['kind'] === 'sick' && (int)$p['ref'] === (int)$p['userid'] ? '_self' : ($p['kind'] === 'home' && (int)$p['ref'] === 0 ? '_flood' : ''));
    if (!isset(faith_prayer_words()[$key]) || $them === null && in_array($key, ['about_rival', 'about_sick', 'about_jail', 'about_love', 'about_home'], true)) {
        return 'about somebody';
    }
    return faith_line('prayers', $key, '', ['who' => $them['name'] ?? '', 'firm' => $firm !== '' ? $firm : 'a company']);
}

/* ---- praying ---- */

/** What has gone right for somebody lately: ['did' => as they would put it, or '', 'ref' => a prayer that was answered, or 0], or null. Two queries at the most. */
function faith_glad(int $id, int $now): ?array
{
    global $db;
    $was = (int)$db->value('SELECT `id` FROM `v4_prayers` WHERE `userid` = ? AND `at` > ? AND `state` = 1 ORDER BY `at` DESC LIMIT 1', [$id, $now - 21 * 86400], 0);
    if ($was > 0) {
        return ['did' => '', 'ref' => $was];
    }
    foreach ($db->all('SELECT `at`, `text` FROM `v4_life_lines` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 3', [$id]) as $l) {
        if ((int)$l['at'] > $now - 4 * 86400 && preg_match('/^(married|opened|joined|founded) [^.;]{2,60}$/', (string)$l['text']) && !preg_match('/\b(their|them|themselves|they)\b/', (string)$l['text'])) {
            return ['did' => (string)$l['text'], 'ref' => 0];
        }
    }
    return null;
}

/**
 * A resident asks for something that they really are short of, whatever fewest others are asking about: the number of the prayer, or 0 when they have asked lately, believe too little, are short of nothing,
 * or enough are waiting. $r, $u: their rows (only `userid` is used). $only: about this and nothing else. Six queries at the most, or in the caller's transaction.
 */
function faith_pray(array $r, array $u, ?int $now = null, string $only = ''): int
{
    global $db;
    $now ??= time();
    $id = (int)($r['userid'] ?? $u['userid']);
    if ($db->value('SELECT 1 FROM `v4_prayers` WHERE `userid` = ? AND `at` > ? LIMIT 1', [$id, $now - MCC_PRAYER_AGAIN]) !== null) {
        return 0;
    }
    $waits = $db->all('SELECT `city`, `kind`, `line`, `at` FROM `v4_prayers` WHERE `state` = 0 LIMIT ' . (MCC_PRAYER_MOST[0] + 1));
    // the pews may not fill the whole tray: they are full of the lovelorn and the out of work, and there is more to life than that
    if ($only === '' && ($waiting = count($waits)) >= MCC_PRAYER_LEAST && ($waiting >= MCC_PRAYER_PEWS[0] || max(array_map('intval', array_column($waits, 'at'))) > $now - MCC_PRAYER_PEWS[1])) {
        return 0;
    }
    $me = count($waits) < MCC_PRAYER_MOST[0] ? faith_prayer_people([$id], $now)[$id] ?? null : null;
    if ($me === null || $me['belief'] < MCC_PRAYER_BELIEF || !isset(faiths()[$me['faith']]) || count(array_filter($waits, fn (array $w): bool => (int)$w['city'] === $me['home'])) >= MCC_PRAYER_MOST[1]) {
        return 0;
    }
    $all = [$id => $me] + faith_prayer_people([$me['rival'], $me['spouse'], $me['sweet'], $me['parent'], $me['heir']], $now);
    $troubles = faith_troubles($me, $all, $me['owns'] > 0 && ($only === '' || $only === 'firm') ? faith_prayer_firms([], [$id]) : [], $now);
    $kinds = array_count_values(array_column($waits, 'kind'));
    $best = null;
    $few = PHP_INT_MAX;
    foreach ($troubles as [$kind, $ref, $sum]) {
        $n = 10 * ($kinds[$kind] ?? 0) + faith_pick("kind/{$id}/{$kind}/" . intdiv($now, 86400), 10);
        if (($only === '' || $only === $kind) && $n < $few) {
            [$best, $few] = [[$kind, $ref, $sum], $n];
        }
    }
    $did = '';
    if ($best === null && ($only === '' || $only === 'thanks')) {        // nobody says thank you while they are short of something
        $glad = faith_glad($id, $now);
        if ($glad === null || ($kinds['thanks'] ?? 0) >= 3) {
            return 0;
        }
        [$best, $did] = [['thanks', $glad['ref'], 0], $glad['did']];
    }
    if ($best === null) {
        return 0;
    }
    [$kind, $ref, $sum] = $best;
    $them = in_array($kind, ['rival', 'sick', 'jail', 'love', 'home'], true) ? $all[$ref] ?? null : null;
    $words = match (true) {
        $kind === 'rival' && in_array($me['temper'], ['hot', 'proud', 'sly'], true) && $them['clout'] >= MCC_PRAYER_PEG[0] => 'rival_peg',
        $kind === 'sick' && $ref === $id => 'sick_self',
        $kind === 'home' && $ref === 0 => 'home_flood',
        $kind === 'thanks' && $ref > 0 => 'thanks_prayer',
        default => $kind,
    };
    $firm = $kind === 'firm' ? resident_plain((string)$db->value('SELECT `name` FROM `v4_firms` WHERE `id` = ?', [$ref], '')) : '';
    $line = faith_prayer_line($words, faiths()[$me['faith']]['creed'], $me, $them, ['sum' => '$' . number_format($sum), 'firm' => $firm, 'did' => $did], "{$id}/" . intdiv($now, 86400), implode("\n", array_column($waits, 'line')));
    return (int)$db->insert('v4_prayers', ['userid' => $id, 'faith' => $me['faith'], 'chapel' => $me['chapel'], 'city' => $me['home'], 'kind' => $kind, 'ref' => $ref, 'sum' => $sum, 'line' => $line, 'at' => $now, 'ends' => $now + MCC_PRAYER_LASTS]);
}

/** A turn in the pews, for whoever has a chapel where they are: they come out a little surer of it, and now and then they have asked for something. */
function faith_pew_turn(array $r, array $u, ?int $now = null): bool
{
    $now ??= time();
    $id = (int)$u['userid'];
    $b = faith_of($id);
    if ($b === null || $b['faith'] === 0 || $b['belief'] < MCC_PRAYER_BELIEF || (faith_chapels()[$b['chapel']]['city'] ?? 0) !== (int)$u['location']) {
        return false;
    }
    faith_move($id, 1);
    faith_pick("pray/{$id}/" . intdiv($now, 86400), MCC_PRAYER_ODDS) === 0 && faith_pray($r, $u, $now);
    return true;
}

/* ---- what comes of it ---- */

/** One that waits, with its chapel and itself locked, or not at all and why. The people it is about are locked before this. */
function faith_prayer_hold(int $id, int $chapel, int $now): array
{
    global $db;
    $chapel > 0 && $db->value('SELECT `id` FROM `v4_chapels` WHERE `id` = ? FOR UPDATE', [$chapel]);
    $p = $db->row('SELECT * FROM `v4_prayers` WHERE `id` = ? FOR UPDATE', [$id]);
    $why = match ((int)($p['state'] ?? -1)) {
        0 => (int)$p['ends'] <= faith_prayers_clock($now) ? 'That candle has just burnt down.' : null,
        1 => 'It is done already: it was answered.',
        2 => 'It is done already: it was refused.',
        3 => 'It is done already: a sign was sent.',
        4 => 'That one ran out before anybody came to it.',
        5 => 'That one has seen to itself.',
        default => 'There is no such prayer. Whoever asked may have left.',
    };
    return $why === null ? $p : string_no($why);
}

/** What everybody who comes to one needs, before anything is locked: the row, and what can be done. Whoever is not here any more is not prayed for. */
function faith_prayer_find(int $id, int $now): array
{
    global $db;
    $p = $db->row('SELECT * FROM `v4_prayers` WHERE `id` = ?', [$id]) ?? string_no('There is no such prayer. Whoever asked may have left.');
    (int)$p['state'] !== 0 && faith_prayer_hold($id, 0, $now);
    return $p;
}

/** The names that the lines want. $them, $firm: whom or what it is about. */
function faith_prayer_with(array $p, array $me, ?array $them, string $firm, int $now): array
{
    $she = $me['gender'] === 'Female';
    return ['name' => $me['name'], 'he' => $she ? 'she' : 'he', 'him' => $she ? 'her' : 'him', 'his' => $she ? 'her' : 'his', 'who' => $them['name'] ?? '', 'city' => city_name((int)$p['city']), 'there' => $them !== null ? city_name($them['home']) : '', 'firm' => $firm, 'day' => date('l', $now), 'faith' => faiths()[(int)$p['faith']]['name'] ?? 'their faith',
        'about' => faith_about($p, $them, $firm)];
}

/** What the street says: a line of that name, by $seed, short enough for the Wire once the names are in, if there is one. */
function faith_street(string $key, string $seed, array $with): string
{
    $lines = faith_prayer_words()[$key];
    $n = count($lines);
    $at = faith_pick($seed, $n);
    for ($i = 0; $i < $n; $i++) {
        $line = faith_fill($lines[($at + $i) % $n], $with);
        if (strlen($line) < 200) {
            return $line;
        }
    }
    return $line;
}

/** Write down what came of it, on the prayer and on the record. $more: another sentence, if there is room for it: the Wire prints 200 letters. The line. */
function faith_prayer_done(array $p, int $state, string $kind, int $weight, string $line, int $now, string $more = '', int $other = 0): string
{
    global $db;
    $line .= $more !== '' && strlen($line) + strlen($more) < 199 ? " {$more}" : '';
    $db->exec('UPDATE `v4_prayers` SET `state` = ?, `done_at` = ?, `said` = ? WHERE `id` = ?', [$state, $now, substr($line, 0, 255), $p['id']]);
    faith_note($kind, $weight, $line, ['city' => (int)$p['city'], 'faith' => (int)$p['faith'], 'chapel' => (int)$p['chapel'], 'who' => (int)$p['userid'], 'other' => $other]);
    return $line;
}

/** A chapel in this city that would have them: another faith's, the one whose creed suits them best, or null. */
function faith_elsewhere(array $me): ?array
{
    $best = null;
    $most = PHP_INT_MIN;
    foreach (faith_chapels() as $c) {
        $f = faiths()[$c['faith']] ?? null;
        if ($f !== null && $c['city'] === $me['home'] && $c['faith'] !== $me['faith'] && ($n = faith_suits($f['creed'], $me['trade'], $me['temper'])) > $most) {
            [$best, $most] = [$c, $n];
        }
    }
    return $best;
}

/** Two residents have nothing against each other from now on. */
function faith_make_up(int $a, int $b): void
{
    global $db;
    $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` IN (?, ?) AND `rival` IN (?, ?)', [$a, $b, $a, $b]);
    $db->exec('DELETE FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [min($a, $b), max($a, $b)]);
}

/** Do what faith_prayers_can() said, with everybody locked. What is said of it besides: ['firm' => the name of a company]. $c: its word on this prayer, asked again under the locks. */
function faith_prayer_does(array $c, array $p, array $me, ?array $them, int $staff, int $now): array
{
    global $db;
    [$id, $ref] = [$me['userid'], (int)$p['ref']];
    switch ($c['how']) {
        case 'debt':
            $db->exec("UPDATE `v4_harrow_payers` SET `due` = 0, `state` = IF(`state` = 'behind', 'pays', `state`) WHERE `kind` = 'man' AND `id` = ?", [$id]);
            harrow_favour('man', $id, 20);
            break;
        case 'rival':
        case 'rival_over':
            faith_make_up($id, $ref);
            break;
        case 'rival_peg':
            sway_give($ref, -min($them['clout'], MCC_PRAYER_PEG[1]));
            break;
        case 'sick':
        case 'sick_self':
            $db->exec('UPDATE `users` SET `hospital` = 0, `hp` = `maxhp` WHERE `userid` = ? AND `user_level` = 0', [$ref]);
            $db->exec('UPDATE `v4_string_sick` SET `state` = 2 WHERE `userid` = ? AND `state` < 2', [$ref]);
            break;
        case 'jail':
            $db->exec('UPDATE `users` SET `jail` = 0 WHERE `userid` = ? AND `user_level` = 0', [$ref]);
            break;
        case 'job':
            $f = firm_get((int)$c['firm'], true) ?? string_no('That company has just shut.');
            if ($f['npc'] !== 1 || $f['state'] !== 'open' || !string_firm_free($f['id'], true)) {
                string_no('That company has just changed hands. Try again.');
            }
            econ_out($f) && string_no('Their hands are out on strike. Try again when it is over.');
            $db->exec('INSERT IGNORE INTO `v4_resident_hands` (`userid`, `firm`, `wage`, `since`) VALUES (?, ?, ?, ?)', [$id, $f['id'], faith_job_wage($f), $now]) === 1 || string_no('They have just found something by themselves.');
            firm_note($f['id'], ["{$me['name']} has been taken on. Nobody remembers putting up a card."]);
            return ['firm' => resident_plain((string)$f['name'])];
        case 'love':
            $db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE (`userid` = ? AND `rival` = ?) OR (`userid` = ? AND `rival` = ?)', [$id, $ref, $ref, $id]);
            ($why = god_wed_no($id, $ref, true)) === null || string_no($why);
            life_wed($id, $ref) || string_no('It cannot be, not today. One of them has just thought better of it.');
            break;
        case 'love_warm':
        case 'home_letter':
            $db->exec('UPDATE `v4_lives` SET `warmth` = LEAST(?, `warmth` + 1), `met` = ? WHERE `userid` IN (?, ?)', [MCC_LIFE_WARM[1], $now, $id, $ref]);
            break;
        case 'firm':
            harrow(true);
            $on = harrow_spend_on('firm', (int)$c['firm'], true);
            if ($on['why'] !== null || $c['cost'] < MCC_HARROW_SPEND_LEAST || $c['cost'] > $on['most']) {
                string_no($on['why'] ?? 'The till has changed since you looked. Look again.');
            }
            $line = harrow_spend_firm($on, $c['cost'], '$' . number_format($c['cost']));
            harrow_note('spend', $line, ['money' => $c['cost'], 'firm' => (int)$c['firm'], 'city' => $on['city'], 'staff' => $staff]);
            return ['firm' => $on['name']];
        case 'hall':
            sway_give($id, MCC_PRAYER_HALL);
            break;
        case 'home':
            faith_home_bar($them, $me) === null || string_no('Something has come up there since you looked. Look again.');
            $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ? AND `state` = 1', [$me['home'], $ref]);
            $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$me['home'], $ref]);
            $pew = array_values(array_filter(faith_chapels(), fn (array $x): bool => $x['city'] === $me['home'] && $x['faith'] === $them['faith']))[0]['id'] ?? 0;
            $db->exec('UPDATE `v4_believers` SET `chapel` = ? WHERE `userid` = ?', [$pew, $ref]);
            break;
    }
    return [];
}

/** Answer one: what the page said would happen happens, and the pews hear of it. ['ok', 'said', 'why']. */
function faith_prayer_answer(int $id, int $staff, ?int $now = null): array
{
    $now ??= time();
    return faith_hand(function () use ($id, $staff, $now): string {
        global $db;
        harrow(true);
        faith_chapels(true);
        $p = faith_prayer_find($id, $now);
        $c = faith_prayer_can($p, $now);
        $c['why'] !== null && string_no($c['why']);
        // the company first, then people, a chapel and the prayer
        isset($c['firm']) && $db->value('SELECT `id` FROM `v4_firms` WHERE `id` = ? FOR UPDATE', [$c['firm']]);
        $two = in_array($p['kind'], ['rival', 'sick', 'jail', 'love', 'home'], true) && (int)$p['ref'] > 0;
        players_lock((int)$p['userid'], ...($two ? [(int)$p['ref']] : []));
        $all = faith_prayer_people([$p['userid'], $two ? $p['ref'] : 0], $now);
        $me = $all[(int)$p['userid']] ?? string_no('They have left the city.');
        $them = $two ? $all[(int)$p['ref']] ?? string_no('They have left the city.') : null;
        $p = faith_prayer_hold($id, (int)$p['chapel'], $now);
        $n = (int)$p['candles'];
        $other = $them !== null && $them['userid'] !== $me['userid'] ? $them['userid'] : 0;
        $firm = faith_prayer_does($c, $p, $me, $them, $staff, $now)['firm'] ?? '';
        $with = faith_prayer_with($p, $me, $them, $firm, $now);
        $line = faith_street("yes_{$c['how']}", "yes/{$id}", $with);
        $more = $n > 0 ? faith_line('prayers', $n === 1 ? 'candles_one' : 'candles', "candles/{$id}", ['n' => $n]) : '';
        $line = faith_prayer_done($p, 1, 'answered', $p['kind'] === 'firm' || $n >= 3 ? 3 : 2, $line, $now, $more, $other);
        faith_move($me['userid'], 15 + min(10, $n));
        $other > 0 && faith_move($other, 5);
        faith_happened("prayer/{$id}", 'answered', $me['home'], (int)$p['faith'], (int)$p['chapel'], min(200, 100 + 10 * $n), $now);
        (int)$p['chapel'] > 0 && faith_chapel_stir((int)$p['chapel'], 8);
        life_note($me['userid'], 'pray', "asked {$with['about']}, and had an answer", $other);
        $envy = faith_prayer_envy($p, $me, $now);
        faith_act('answer', $id, (int)$p['city'], $staff, "{$me['name']} asked {$with['about']}, and has it" . ($c['cost'] > 0 ? ', for $' . number_format($c['cost']) . ' out of the vault' : '') . '.');
        if ($c['cost'] > 0) {                                            // the vault is the last row anybody locks
            harrow_out($c['cost'], $now) || string_no('There is not that much left for today.');
            harrow_heat(MCC_HARROW_TALK['firm']);
        }
        return $line . ($envy !== '' ? " {$envy}" : '');
    });
}

/** One time in three, somebody in the next seat would like to know why them. What is said of it, or ''. */
function faith_prayer_envy(array $p, array $me, int $now): string
{
    global $db;
    if ((int)$p['chapel'] === 0 || faith_pick("envy/{$p['id']}", 3) !== 0) {
        return '';
    }
    $pew = $db->all('SELECT `b`.`userid`, `u`.`username` FROM (SELECT `userid` FROM `v4_believers` WHERE `chapel` = ? ORDER BY `belief` DESC LIMIT 14) AS `b` INNER JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid` WHERE `b`.`userid` NOT IN (?, ?) ORDER BY `b`.`userid`', [(int)$p['chapel'], $me['userid'], faith_chapels()[(int)$p['chapel']]['preacher'] ?? 0]);
    if (!$pew) {
        return '';
    }
    $other = $pew[faith_pick("next/{$p['id']}", count($pew))];
    $line = faith_line('prayers', 'jealous', "jealous/{$p['id']}", ['other' => resident_plain((string)$other['username']), 'name' => $me['name']]);
    faith_move((int)$other['userid'], -8);
    faith_note('envy', 1, $line, ['city' => (int)$p['city'], 'faith' => (int)$p['faith'], 'chapel' => (int)$p['chapel'], 'who' => (int)$other['userid'], 'other' => $me['userid']]);
    return $line;
}

/** A prayer, whoever it is by and whom it is about, held for a refusal or a sign: [prayer, me, them or null, names]. */
function faith_prayer_take(int $id, int $now): array
{
    faith_chapels(true);
    $p = faith_prayer_find($id, $now);
    [$all, $firms] = faith_prayers_know([$p], $now);
    $me = $all[(int)$p['userid']] ?? string_no('They have left the city.');
    $them = in_array($p['kind'], ['rival', 'sick', 'jail', 'love', 'home'], true) ? $all[(int)$p['ref']] ?? null : null;
    $firm = $p['kind'] === 'firm' ? resident_plain((string)($firms[(int)$p['ref']]['name'] ?? '')) : '';
    return [$p, $me, $them, faith_prayer_with($p, $me, $them, $firm, $now)];
}

/** Refuse one. Some believe less for it, some more, and somebody who did not believe much may get up and go. ['ok', 'said', 'why']. */
function faith_prayer_refuse(int $id, int $staff, ?int $now = null): array
{
    $now ??= time();
    return faith_hand(function () use ($id, $staff, $now): string {
        global $db;
        [$p, $me, $them, $with] = faith_prayer_take($id, $now);
        $p = faith_prayer_hold($id, (int)$p['chapel'], $now);
        $p['kind'] === 'thanks' && string_no('There is nothing in it to refuse.');
        $by = (MCC_PRAYER_REFUSED[$me['temper']] ?? 0) + ((faiths()[$me['faith']]['creed'] ?? '') === 'owed' ? 3 : 0);     // whoever holds that everything is owed was not expecting much
        faith_move($me['userid'], $by);
        faith_happened("prayer/{$id}", 'refused', $me['home'], (int)$p['faith'], (int)$p['chapel'], 40, $now);
        (int)$p['chapel'] > 0 && faith_chapel_stir((int)$p['chapel'], -3);
        $held = in_array($me['userid'], [...array_column(faith_chapels(), 'preacher'), ...array_column(faiths(), 'prophet')], true);
        $act = "{$me['name']} asked {$with['about']}, and was told no.";
        if ($by >= 0 || $held || $me['hospital'] > 0 || $me['belief'] + $by >= MCC_PRAYER_LEAVES || faith_pick("leaves/{$id}", 2) !== 0) {
            $line = faith_prayer_done($p, 2, 'refused', 1, faith_street('no_' . ($me['hospital'] > 0 ? 'bed' : (isset(MCC_PRAYER_REFUSED[$me['temper']]) ? $me['temper'] : 'cold')), "no/{$id}", $with), $now, '', $them['userid'] ?? 0);
            faith_act('refuse', $id, (int)$p['city'], $staff, $act . ($by > 0 ? ' It has only made them surer.' : ' They have not taken it well.'));
            return $line;
        }
        $to = faith_elsewhere($me);
        $others = $to !== null ? faiths()[$to['faith']]['name'] : '';
        $db->exec('UPDATE `v4_believers` SET `faith` = ?, `chapel` = ?, `belief` = ?, `lean` = ?, `since` = ? WHERE `userid` = ?', $to !== null ? [$to['faith'], $to['id'], 50, 25, $now, $me['userid']] : [0, 0, 0, -30, $now, $me['userid']]);
        life_note($me['userid'], 'pray', "asked {$with['about']}, was told no, and " . ($to !== null ? "went over to {$others}" : "gave up {$with['faith']}"));
        $line = faith_prayer_done($p, 2, 'refused', 2, faith_street($to !== null ? 'over' : 'left', "left/{$id}", $with + ['others' => $others]), $now, '', $them['userid'] ?? 0);
        faith_act('refuse', $id, (int)$p['city'], $staff, $act . ($to !== null ? " They have gone over to {$others}." : ' They believe in nothing now.'));
        return $line;
    });
}

/** Send a sign instead. It costs nothing: they believe it a good deal more, do something about it that is like them, and their chapel cannot agree what it meant. ['ok', 'said', 'why']. */
function faith_prayer_sign(int $id, string $sign, int $staff, ?int $now = null): array
{
    if (!isset(MCC_FAITH_SIGNS[$sign])) {
        return ['ok' => false, 'said' => '', 'why' => 'There is no such sign.'];
    }
    $now ??= time();
    return faith_hand(function () use ($id, $sign, $staff, $now): string {
        [$p, $me, , $with] = faith_prayer_take($id, $now);
        $foe = $me['temper'] === 'kind' && $me['rival'] > 0 ? faith_prayer_people([$me['rival']], $now)[$me['rival']] ?? null : null;
        $chapel = (int)$p['chapel'];
        [$deed, $gave] = faith_sign_deed($me, $foe, $chapel, $now);
        $p = faith_prayer_hold($id, $chapel, $now);
        // told by itself, and again for a line that has said their name already. Whoever is in a hospital bed sees it from there
        $with['sign'] = faith_line('prayers', "sign_{$sign}", "sign/{$id}", ['name' => $me['name']]);
        $with['seen'] = faith_line('prayers', ($me['hospital'] > 0 ? 'ward_' : 'seen_') . $sign, "sign/{$id}", $with);
        $deed = $me['hospital'] > 0 ? 'deed_bed' : $deed;
        $with['who'] = $foe['name'] ?? $with['who'];
        faith_move($me['userid'], 20 + ($me['temper'] === 'nervy' ? 10 : 0));
        faith_happened("prayer/{$id}", 'sign', $me['home'], (int)$p['faith'], $chapel, 80, $now);
        $line = faith_prayer_done($p, 3, 'sign', 2, faith_street($deed, "deed/{$id}", $with), $now, '', $foe['userid'] ?? 0);
        life_note($me['userid'], 'pray', "asked {$with['about']}, and saw something that has not been explained");
        $name = faith_chapels()[$chapel]['name'] ?? '';
        $argue = '';
        if ($name !== '') {                                              // two people, two readings
            faith_chapel_stir($chapel, $me['temper'] === 'hot' ? 8 : 3, 8 + faith_pick("strain/{$id}", 8) + ($me['temper'] === 'hot' ? 3 : 0));
            $argue = faith_fill(faith_line('prayers', 'argue', "argue/{$id}", ['chapel' => $name]), []);
            faith_note('argue', 1, $argue, ['city' => (int)$p['city'], 'faith' => (int)$p['faith'], 'chapel' => $chapel]);
        }
        faith_act('sign', $id, (int)$p['city'], $staff, "{$me['name']} asked {$with['about']}, and got a sign: " . lcfirst(MCC_FAITH_SIGNS[$sign]) . '.' . ($gave > 0 ? ' They have put $' . number_format($gave) . ' on the plate.' : ''));
        return $line . ($argue !== '' ? " {$argue}" : '');
    });
}

/** What somebody of that temper does about a sign, and it is done: [the key of its line, money that went from what they had put by onto the plate]. $foe: whom a kind one cannot stand, or null. */
function faith_sign_deed(array $me, ?array $foe, int $chapel, int $now): array
{
    global $db;
    $id = $me['userid'];
    switch ($me['temper']) {
        case 'hot':
            return ['deed_hot', 0];                                      // they preach it: more of everything in the chapel
        case 'proud':
        case 'sly':
            $me['against'] || sway_give($id, $me['temper'] === 'proud' ? 4 : 2);     // clout is worth votes: not while a player is on the same ballot
            return ["deed_{$me['temper']}", 0];
        case 'nervy':
            return ['deed_nervy', 0];
        case 'kind':
            $foe !== null && faith_make_up($id, $foe['userid']);
            return [$foe !== null ? 'deed_kind' : 'deed_kind_plain', 0];
    }
    if ($chapel > 0 && $me['temper'] === 'cold' && !harrow_spared([$id])) {
        $saved = (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ? FOR UPDATE', [$id], 0);
        $gave = min(500, intdiv($saved, 200));
        if ($gave >= 10 && $saved - $gave >= harrow_floor($id, $me['level'])) {
            // both ends of it at once, or neither
            if ($db->exec('UPDATE `v4_chapels` SET `plate` = `plate` + ?, `taken` = `taken` + ? WHERE `id` = ? AND `ended` = 0', [$gave, $gave, $chapel]) === 1) {
                $db->exec('UPDATE `v4_resident_means` SET `saved` = `saved` - ? WHERE `userid` = ? AND `saved` >= ?', [$gave, $id, $gave]) === 1 || string_no('Their savings have just moved. Try again.');
                return ['deed_cold', $gave];
            }
        }
    }
    return ['deed_cold_plain', 0];
}

/* ---- the step ---- */

/**
 * What time it is for whoever waits: a prayer lasts three days while the residents are about, and not while they stand still. Then it is when faith_prayers_step() was last there. From the settings that are read already: no query.
 */
function faith_prayers_clock(?int $now = null): int
{
    global $set;
    $now ??= time();
    $seen = (int)(json_decode((string)($set['resident_marks'] ?? ''), true)['prayers']['seen'] ?? 0);
    return $seen > 0 && $seen < $now && ((int)($set['resident_paused'] ?? 0) === 1 || $now - $seen > MCC_PRAYER_STOOD) ? $seen : $now;
}

/** Whether there is anything to do: a prayer that has run out, too few of them, or it is a while since anybody looked whether they are still so. One query out of the tray. */
function faith_prayers_due(array $m, ?int $now = null): bool
{
    global $db;
    $now ??= time();
    $t = $db->row('SELECT COUNT(*) AS `n`, COALESCE(MIN(`ends`), 0) AS `next` FROM `v4_prayers` WHERE `state` = 0');
    return (int)$t['n'] < MCC_PRAYER_LEAST || (int)$t['next'] <= $now || (int)($m['prayers']['look'] ?? 0) <= $now - 1800 || ((int)$t['n'] < MCC_PRAYER_MOST[0] && (int)($m['prayers']['heard'] ?? 0) <= $now - 1800);
}

/** Whether what somebody prayed about came to nothing, and did not come right: whoever it was has gone or is with somebody else, the company is shut, or the votes are counted. */
function faith_prayer_lost(array $p, array $me, ?array $them, array $firms): bool
{
    $ref = (int)$p['ref'];
    return match ((string)$p['kind']) {
        'sick', 'jail', 'rival' => $them === null,
        'love' => $me['spouse'] !== $ref,
        'home' => $ref > 0 && ($them === null || $me['spouse'] !== $ref),
        'firm' => ($firms[$ref]['state'] ?? '') !== 'open' || $firms[$ref]['owner'] !== $me['userid'],
        'hall' => true,
        default => false,
    };
}

/** Those that ran out, or came right by themselves, are written off: how many. $rows: them. */
function faith_prayers_over(array $rows, int $now): int
{
    global $db;
    if (!$rows) {
        return 0;
    }
    [$all, $firms] = faith_prayers_know($rows, $now);
    return $db->transaction(function () use ($db, $rows, $all, $firms, $now): int {
        $n = 0;
        foreach ($rows as $p) {
            $id = (int)$p['id'];
            $me = $all[(int)$p['userid']] ?? null;
            if ($me === null) {
                $n += $db->exec('DELETE FROM `v4_prayers` WHERE `id` = ? AND `state` = 0', [$id]);
                continue;
            }
            $still = faith_still($p, $all, $firms, $now);
            if ($still && (int)$p['ends'] > $now || $db->value('SELECT 1 FROM `v4_prayers` WHERE `id` = ? AND `state` = 0 FOR UPDATE', [$id]) === null) {
                continue;
            }
            $them = in_array($p['kind'], ['rival', 'sick', 'jail', 'love', 'home'], true) ? $all[(int)$p['ref']] ?? null : null;
            $with = faith_prayer_with($p, $me, $them, $p['kind'] === 'firm' ? resident_plain((string)($firms[(int)$p['ref']]['name'] ?? '')) : '', $now);
            $mended = !$still;
            if ($mended && faith_prayer_lost($p, $me, $them, $firms)) {  // it is over, and not well: nobody is told, and nobody makes a remark
                $n += $db->exec('UPDATE `v4_prayers` SET `state` = 5, `done_at` = ? WHERE `id` = ?', [$now, $id]);
                continue;
            }
            // a thank you wants no answer, and is none the worse for having had none
            $by = $mended ? 4 : ($p['kind'] === 'thanks' ? 0 : ($me['temper'] === 'kind' || $me['temper'] === 'cold' ? -3 : -6));
            $by !== 0 && faith_move($me['userid'], $by);
            if ($p['kind'] === 'thanks') {
                $db->exec('UPDATE `v4_prayers` SET `state` = 4, `done_at` = ? WHERE `id` = ?', [$now, $id]);
            } else {
                $mended || faith_happened("prayer/{$id}", 'silence', $me['home'], (int)$p['faith'], (int)$p['chapel'], 25, $now);
                faith_prayer_done($p, $mended ? 5 : 4, $mended ? 'mended' : 'silence', 1, faith_street($mended ? 'mended' : 'silence', "over/{$id}", $with), $now, '', $them['userid'] ?? 0);
            }
            $n++;
        }
        return $n;
    });
}

/** Who might have something of one kind to ask for: a few numbers, by index. $at: where in the city to begin, 0 to 99. */
function faith_prayers_listen(string $kind, int $at, int $now): array
{
    global $db;
    $from = (int)$db->value('SELECT `userid` FROM `v4_residents` WHERE `userid` >= (SELECT FLOOR(MIN(`userid`) + (MAX(`userid`) - MIN(`userid`)) * ? / 100) FROM `v4_residents`) ORDER BY `userid` LIMIT 1', [$at], 0);
    $few = fn (string $what, string $where, array $with = []): string => "SELECT STRAIGHT_JOIN `r`.`userid` FROM `v4_residents` AS `r` {$what} WHERE `r`.`userid` BETWEEN {$from} AND " . ($from + 600) . " AND `r`.`state` = 1 AND {$where} LIMIT 24";
    $of = 'SELECT STRAIGHT_JOIN `l`.`userid` FROM (SELECT `userid` FROM `users` WHERE `%1$s` >= ' . MCC_PRAYER_BED . ' AND `user_level` = 0 LIMIT 40) AS `u` INNER JOIN `v4_lives` AS `l` ON `l`.`%2$s` = `u`.`userid`';
    $sql = match ($kind) {
        'debt' => "SELECT `id` AS `userid` FROM (SELECT `id` FROM `v4_harrow_payers` WHERE `kind` = 'man' AND `due` >= " . MCC_PRAYER_DEBT . ' ORDER BY `due` DESC LIMIT 60) AS `x`',
        'rival' => $few('', '`r`.`rival` > 0'),
        'sick' => '(SELECT `userid` FROM `users` WHERE `hospital` >= ' . MCC_PRAYER_BED . ' AND `user_level` = 0 LIMIT 20) UNION (' . sprintf($of, 'hospital', 'spouse') . ') UNION (' . sprintf($of, 'hospital', 'heir') . ')',
        'jail' => '(' . sprintf($of, 'jail', 'spouse') . ') UNION (' . sprintf($of, 'jail', 'heir') . ') UNION (' . sprintf($of, 'jail', 'sweet') . ')',
        'job' => $few('LEFT JOIN `v4_resident_hands` AS `h` ON `h`.`userid` = `r`.`userid` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid`', '`h`.`userid` IS NULL AND `u`.`gang` = 0'),
        'love' => $few('INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid`', '`l`.`sweet` > 0 AND `l`.`spouse` = 0'),
        'firm' => "SELECT `owner` AS `userid` FROM (SELECT `owner` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `till` LIMIT 40) AS `x`",
        'hall' => 'SELECT `userid` FROM `v4_hall_candidates` WHERE `week` IN (' . faith_ballots($now) . ')',
        'home' => $few('INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `l`.`spouse`', '`x`.`home` <> `r`.`home`'),
        'thanks' => 'SELECT `userid` FROM (SELECT `userid`, `kind` FROM `v4_life_lines` ORDER BY `id` DESC LIMIT 800) AS `x` WHERE `kind` IN (\'wed\', \'firm\', \'gang\')',
    };
    $ids = array_unique(array_map('intval', array_column($db->all($sql), 'userid')));
    if ($kind === 'home' && !$ids) {                                     // or the river has come to them
        foreach (city_names() as $city => $_) {
            if (faith_flooded($city, $now)) {
                return array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = ? AND `userid` >= ? ORDER BY `userid` LIMIT 24', [$city, $from]), 'userid'));
            }
        }
    }
    return $ids;
}

/**
 * Every five minutes: prayers that have run out are heard by nobody, those that came right are written off, and when hardly anybody is asking for anything, somebody with a real trouble is found who might. At
 * most four of the first, and two of the last, in one step. What it did, for tests: [over, new].
 */
function faith_prayers_step(array &$m, ?int $now = null): array
{
    global $db;
    $now ??= time();
    $m['prayers'] = is_array($m['prayers'] ?? null) ? $m['prayers'] : [];
    $stood = $now - (int)($m['prayers']['seen'] ?? $now);
    $stood > MCC_PRAYER_STOOD && $db->exec('UPDATE `v4_prayers` SET `ends` = `ends` + ? WHERE `state` = 0', [$stood]);      // nobody's candle burns while the city stands still
    $m['prayers']['seen'] = $now;
    $over = faith_prayers_over($db->all('SELECT * FROM `v4_prayers` WHERE `state` = 0 AND `ends` <= ? ORDER BY `ends` LIMIT 4', [$now]), $now);
    if ($over === 0 && (int)($m['prayers']['look'] ?? 0) <= $now - 1800) {
        $rows = $db->all('SELECT * FROM `v4_prayers` WHERE `state` = 0 AND `id` > ? ORDER BY `id` LIMIT 8', [(int)($m['prayers']['at'] ?? 0)]);
        $m['prayers']['at'] = count($rows) === 8 ? (int)end($rows)['id'] : 0;
        $m['prayers']['look'] = count($rows) === 8 ? (int)($m['prayers']['look'] ?? 0) : $now;
        $over = faith_prayers_over($rows, $now);
        $db->exec('DELETE FROM `v4_prayers` WHERE `state` IN (1, 2, 3, 4, 5) AND `ends` < ? LIMIT 200', [$now - MCC_FAITH_KEEP]);
    }
    $new = 0;
    $waiting = (int)$db->value('SELECT COUNT(*) FROM `v4_prayers` WHERE `state` = 0', [], 0);
    if ($waiting < MCC_PRAYER_LEAST || ($waiting < MCC_PRAYER_MOST[0] && (int)($m['prayers']['heard'] ?? 0) <= $now - 1800)) {
        // with enough of them waiting, it is what the pews seldom ask for that somebody goes and listens for
        $kinds = $waiting < MCC_PRAYER_LEAST ? array_keys(MCC_PRAYERS) : array_values(array_diff(array_keys(MCC_PRAYERS), MCC_PRAYER_OFTEN));
        $m['prayers']['heard'] = $now;
        for ($i = $waiting < MCC_PRAYER_LEAST ? 2 : 1; $i > 0; $i--) {
            $turn = (int)($m['prayers']['turn'] ?? 0);
            $m['prayers']['turn'] = ($turn + 1) % 1000000;
            $kind = $kinds[$turn % count($kinds)];
            $ids = faith_prayers_listen($kind, faith_pick("listen/{$turn}/" . intdiv($now, 300), 100), $now);
            $ids = $ids ? $db->all('SELECT `b`.`userid` FROM `v4_believers` AS `b` WHERE `b`.`userid` IN (' . implode(', ', $ids) . ') AND `b`.`faith` > 0 AND `b`.`belief` >= ' . MCC_PRAYER_BELIEF . ' AND NOT EXISTS (SELECT 1 FROM `v4_prayers` AS `p` WHERE `p`.`userid` = `b`.`userid` AND `p`.`at` > ?) ORDER BY `b`.`userid`', [$now - MCC_PRAYER_AGAIN]) : [];
            for ($k = 0, $n = count($ids), $first = $n > 0 ? faith_pick("who/{$turn}/{$now}", $n) : 0; $k < min(2, $n); $k++) {
                $who = $ids[($first + $k) % $n];
                if (faith_pray($who, $who, $now, $kind) > 0) {
                    $new++;
                    break;
                }
            }
        }
    }
    return [$over, $new];
}

resident_house_step('prayers', 300, function (array &$m): void {
    faith_prayers_step($m);
}, fn (array $m): bool => faith_prayers_due($m));

resident_does('chapel', ['organ' => 4, 'nurse' => 2, '' => 1], fn (array $r, array $u): bool => faith_pew_turn($r, $u), 'In the pews');
