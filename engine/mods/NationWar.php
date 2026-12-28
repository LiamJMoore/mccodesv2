<?php
declare(strict_types=1);

/**
 * LMCodes: a short war between two cities, fought by the people who live in them (Nation.php).
 *
 * HOW ONE BEGINS. Two cities have been in a cold war for two days, and the Don of one of them finds more reasons for it than against it: temper, party, clout, purse, and people at home who had better be angry
 * at somebody else (nation_war_score()). One war at a time in the whole union, six days of rest after it, never while a city is under water, never between cities with a pact, never with a city that a player
 * or nobody is Don of. An administrator has one more reason to give them, and that is all it is.
 *
 * IT GOES LIKE THIS. A letter with a date in it, asking for money, a trade deal or an apology. The other Don has some hours to give in, and does if there is more for it than against it (nation_war_yield()). If not, two to
 * four days of war. The front is a number from -100 (the city that got the letter has won) to 100 (the one that sent it has). It moves once an hour by who has more people, supplies, nerve and trade, is
 * held up by whoever is close to home, and has a little luck in it that follows from the number of the war and the hour. At either end somebody has won. A war that runs out of days goes to
 * whoever is well ahead, or to nobody; and four times a day somebody asks whether both have had enough (nation_war_tired()).
 *
 * WHO FIGHTS. Up to two dozen volunteers a side, by temper. They keep their homes and their jobs. Every hour or so two of them meet, by the rules of any fight between two residents
 * (resident_fight()), and whoever loses may see a hospital by the ordinary rules. Never anybody a player counts on: string_flood_free_sql(), and besides that nobody a player stands behind, has a price on or is on good terms
 * with (nation_war_ok_sql()). Two whose gangs are at war do not meet here, so no gang gains or loses by it. A resident fights as a resident (resident_as()): no bounty is collected, nothing counts for anybody's missions.
 *
 * WHO LEAVES. When a city is well behind, some of its people go: a few at a time, whoever scares easily first, to a city whose border is open to them and whose Don will have them (nation_war_hosts()). They leave their post, and live
 * and look for work where they are let in. After the peace most go home within some days, and some stay. A city where a player is Don is not asked, and takes in nobody. Owners of companies and presidents of gangs stay where they are.
 *
 * WHAT IT COSTS. Supplies out of the fund and into the tills of the city's own companies, up to a twenty-fifth of what it has to spend a day, bad trade, and people at home who get angrier every day and with everybody who is hurt.
 * The peace has terms: money from fund to fund, what the fund cannot pay today as a debt, a border shut for some days, something the two will hold against each other for weeks, clout, and a scandal, which may cost the Don
 * who lost badly the office by the ordinary odds. No city pays more than a tenth of what it has to spend in one day for all of this.
 *
 * PLAYERS lose nothing by any of it, and nothing is decided for them. When one becomes Don of either city there is peace that minute, on even terms. They may read about it, sign for peace once, and offer a table if they are Don of a
 * third city. Neither costs or gives them anything.
 *
 * It all goes by the time that is written down with it, one small thing at each step, and nothing is made up for: a game that stood still for a week finds the war out of days, and has peace.
 *
 * Locks: the row in v4_nation_wars, an office, companies by number, people by number, v4_big_pulse, v4_hall_fund by city, v4_nation_ties, v4_nation_city. Nearly everything runs under the residents' own lock.
 */
const MCC_NWAR_FOE = 2 * 86400;             // how long two cities have to have been in a cold war
const MCC_NWAR_REST = 6 * 86400;            // from one peace to the next letter
const MCC_NWAR_SCORE = 45;                  // reasons it takes
const MCC_NWAR_WORD = 40;                   // what somebody's whisper weighs, at the least
const MCC_NWAR_LOOK = 6 * 3600;             // between two looks at whether anybody wants one, and whether both have had enough
const MCC_NWAR_TALK = [6, 18];              // hours to answer the letter
const MCC_NWAR_YIELD = 15;                  // points for giving in, to give in
const MCC_NWAR_LAST = [48, 96];             // hours of war
const MCC_NWAR_SIDE = 24;                   // volunteers a side
const MCC_NWAR_HURT = 40;                   // after so many in hospital the fighting is done by letter
const MCC_NWAR_FIGHT = [1800, 7200];        // seconds from one skirmish to the next
const MCC_NWAR_LEVELS = 25;                 // levels between two who meet
const MCC_NWAR_BUY = [8 * 3600, 75, 60000]; // seconds between two orders, which part of the purse, and the most
const MCC_NWAR_LEAD = 25;                   // points ahead that count as winning when the days run out
const MCC_NWAR_FLEE = [20, 120, 4, 1800];   // points behind before anybody leaves, the most who do, how many at a time, seconds between
const MCC_NWAR_TIRED = 60;                  // points for peace, for peace
const MCC_NWAR_SIGNS = 12;                  // what players' names under it can add to that
const MCC_NWAR_TABLE = 15;                  // and an offer to host the talks
const MCC_NWAR_HOME = 4 * 86400;            // in which everybody makes up their mind about going home
const MCC_NWAR_PAYS = ['won' => [15, 500000, 14, 12], 'tired' => [6, 200000, 10, 5]];         // how it ended => percent of the loser's purse, the most, days to pay what is left, clout either way
const MCC_NWAR_KEEP = 30 * 86400;           // how long it is written down who fought and who left

/* ---- what the others ask ---- */

/** A row as the rest of this wants it: whole numbers, and what it remembers as an array. */
function nation_war_unpack(array $w): array
{
    foreach (['id', 'a', 'b', 'front', 'began', 'ends', 'ended', 'won'] as $k) {
        $w[$k] = (int)$w[$k];
    }
    return ['st' => firm_unpack_st((string)$w['st'])] + $w;
}

/** The last war there was, on or over, or null. One query, kept. */
function nation_war_latest(): ?array
{
    global $db;
    return nation_kept('war', function () use ($db): ?array {
        $w = $db->row('SELECT * FROM `v4_nation_wars` ORDER BY `id` DESC LIMIT 1');
        return $w === null ? null : nation_war_unpack($w);
    });
}

/** The war that is on: 'id', 'a' who sent the letter, 'b' who got it, 'phase' talk or war, 'front' -100 to 100 (above nought: a is ahead), 'began', 'ends', or null. After the peace it is over. One query, kept. */
function nation_war(): ?array
{
    $w = nation_war_latest();
    return $w !== null && $w['ended'] === 0 ? $w : null;
}

/** SQL about `r` for "not on a front and not a refugee". */
function nation_war_free(): string
{
    return 'NOT EXISTS (SELECT 1 FROM `v4_nation_war_people` AS `nwp` WHERE `nwp`.`userid` = `r`.`userid` AND `nwp`.`state` < 5)';
}

/** Nobody any player counts on, as SQL about `r` and `u`: whoever a flood leaves alone, and a player's climber or somebody who owes one a favour, one with a player's price on their head, and one who is on good terms with a player. */
function nation_war_ok_sql(): string
{
    return string_flood_free_sql() . " AND NOT EXISTS (SELECT 1 FROM `v4_king_patrons` AS `kp` WHERE `kp`.`climber` = `r`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_king_owed` AS `ko` WHERE `ko`.`resident` = `r`.`userid` AND `ko`.`owed` > 0)
        AND NOT EXISTS (SELECT 1 FROM `v3_bounties` AS `bo` WHERE `bo`.`target` = `r`.`userid` AND `bo`.`status` = 'open' AND NOT EXISTS (SELECT 1 FROM `v4_residents` AS `bp` WHERE `bp`.`userid` = `bo`.`placer`))
        AND NOT EXISTS (SELECT 1 FROM `v4_resident_bonds` AS `rb` WHERE `rb`.`resident` = `r`.`userid` AND `rb`.`standing` >= 3)";
}

/** Which of these may fight or leave: id => anything. */
function nation_war_ok(array $ids): array
{
    global $db;
    return $ids ? array_flip(array_map(intval(...), array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', array_map(intval(...), $ids)) . ') AND `r`.`state` = 1 AND `u`.`user_level` = 0 AND ' . nation_war_ok_sql()), 'userid'))) : [];
}

/** A deal between two cities, if deals are to be had at all. */
function nation_war_deal(int $a, int $b, string $kind): ?array
{
    return function_exists('nation_deal') ? nation_deal($a, $b, $kind) : null;
}

/** Whether a city is under water, or getting over it. */
function nation_war_flood(): bool
{
    return (bool)array_filter(strings_on(), fn (array $s): bool => $s['kind'] === 'flood');
}

/** Why there can be no war between these two now, or null. $lock: the place of the one war is held. */
function nation_war_bar(int $a, int $b, ?int $now = null, bool $lock = false): ?string
{
    global $db;
    $now ??= time();
    $all = hall_state();
    if (!isset($all[$a], $all[$b]) || $a === $b) {
        return 'It takes two cities.';
    }
    if ($db->value("SELECT 1 FROM `v4_nation_wars` WHERE `slot` = 'war'" . ($lock ? ' FOR UPDATE' : '')) !== null) {
        return 'There is a war on already, and one is enough.';
    }
    $last = nation_war_latest();
    if ($last !== null && $last['ended'] + MCC_NWAR_REST > $now) {
        return 'They have only just got over the last one. Try again on ' . date('l j F, H:i', $last['ended'] + MCC_NWAR_REST) . '.';
    }
    foreach ([$a, $b] as $c) {
        if (nation_player($c)) {
            return 'A player is Don of ' . city_name($c) . ', and nobody takes that city to war but them.';
        }
        if (nation_don($c) === null) {
            return 'Nobody in ' . city_name($c) . ' has the office, so there is nobody to be at war with.';
        }
    }
    if (nation_war_flood()) {
        return 'There is a city under water, and nobody would come.';
    }
    if (nation_war_deal($a, $b, 'pact') !== null) {
        return 'There is a pact between those two.';
    }
    $homes = string_homes();
    return min($homes[$a] ?? 0, $homes[$b] ?? 0) < 10 ? 'Hardly anybody lives in one of them.' : null;
}

/* ---- why one begins, and why it does not ---- */

/** A list of reasons without the empty ones, the weightiest first, and the sum: [points, [[words, points], ...]]. */
function nation_war_sum(array $why): array
{
    $why = array_values(array_filter($why, fn (array $w): bool => $w[1] !== 0));
    usort($why, fn (array $x, array $y): int => abs($y[1]) <=> abs($x[1]));
    return [array_sum(array_column($why, 1)), $why];
}

/** What speaks for a war with $b in the eyes of the Don of $a, and what against. No query but what is kept already. */
function nation_war_score(int $a, int $b, int $now): array
{
    [$don, $them] = [nation_don($a), nation_don($b)];
    if ($don === null || $them === null) {
        return [-100, [['There is nobody to decide it', -100]]];
    }
    $t = nation_tie($a, $b);
    $anger = nation_cities()[$a]['anger'];
    $purse = nation_purse($a);
    $between = hall_between($don['party'], $them['party']);
    $keen = in_array($don['temper'], ['hot', 'proud', 'sly'], true);
    return nation_war_sum([
        ['How things are between ' . city_name($a) . ' and ' . city_name($b), max(0, min(25, intdiv(-$t['score'] - 40, 2)))],
        match ($don['temper']) {
            'hot' => ['The Don has thrown an inkwell already', 20], 'proud' => ['The Don does not forget a tone of voice', 14], 'sly' => ['The Don has worked out what there is in it', 5],
            'cold' => ['The Don can wait', -4], 'nervy' => ['The Don has seen a war, on a poster', -14], 'kind' => ['The Don asks who would have to go', -20], default => ['', 0],
        },
        match ($don['party']) {
            'bell' => ['Their party likes to settle things in the open', 12], 'gate' => ['Their party has always wanted a wall, and something behind it', 8], 'lamp' => ['Their party never saw anybody improved by it', -12],
            'rate' => ['Their party would like to know who does the work meanwhile', -8], 'door' => ['Their party sells to both', -3], default => ['', 0],
        },
        [$between < 0 ? 'The two parties cannot stand each other' : 'The two parties get on, whatever the cities do', $between < 0 ? -4 * $between : -3 * $between],
        $don['clout'] >= 60 ? ['The Don is listened to, and knows it', 6] : ($don['clout'] < 10 ? ['Nobody listens to the Don, and a drum would help', 4] : ['', 0]),
        $purse >= 400000 ? ['There is money for boots', 8] : ($purse < 60000 ? ['There is no money for boots', -15] : ['', 0]),
        $anger >= 300 ? [$keen ? 'People are angry at home, and could be angry at somebody else' : 'People are angry enough at home', $keen ? min(15, intdiv($anger - 200, 20)) : -min(10, intdiv($anger - 200, 30))] : ['', 0],
        ['How the Don slept', crc32("{$a}/{$b}/{$don['who']}/" . intdiv($now, 86400)) % 11 - 5],
    ]);
}

/** Who is nearest to one, of all that have been in a cold war for long enough: [[points, a, b, why], ...], the keenest first. */
function nation_war_keen(int $now, int $for = MCC_NWAR_FOE): array
{
    $all = [];
    foreach (nation_ties() as $t) {
        if ($t['mood'] !== 'foe' || $t['since'] > $now - $for) {
            continue;
        }
        foreach ([[$t['a'], $t['b']], [$t['b'], $t['a']]] as [$x, $y]) {
            if (nation_don($x) !== null && nation_don($y) !== null) {
                [$n, $why] = nation_war_score($x, $y, $now);
                $all[] = [$n, $x, $y, $why];
            }
        }
    }
    usort($all, fn (array $x, array $y): int => [$y[0], $x[1], $x[2]] <=> [$x[0], $y[1], $y[2]]);
    return $all;
}

/** Whether anybody wants one. Four times a day. */
function nation_war_brew(int $now): int
{
    global $db;
    $last = nation_war_latest();
    $db->exec('DELETE FROM `v4_nation_war_people` WHERE `war` < ? AND `at` < ? ORDER BY `war` LIMIT 300', [$last['id'] ?? 0, $now - MCC_NWAR_KEEP]);
    $rest = ($last['ended'] ?? 0) + MCC_NWAR_REST;
    if ($rest > $now) {
        return min($rest, $now + 86400);
    }
    foreach (nation_war_keen($now) as [$n, $a, $b]) {
        if ($n < MCC_NWAR_SCORE) {
            break;
        }
        if (nation_war_bar($a, $b, $now) === null) {
            $db->transaction(fn () => nation_war_start($a, $b, '', $now));
            return $now + 60;
        }
    }
    return $now + MCC_NWAR_LOOK;
}

/** What a letter asks for, in words. */
function nation_war_wants(array $d): string
{
    return match ($d['kind']) { 'money' => money_formatter((int)$d['money']), 'deal' => 'a trade deal on its own terms', default => 'a written apology' };
}

/**
 * $a sends $b a letter. $why: what it is about, a few plain words that go after "The matter is", or '' for one of ours. $word: points that somebody's whisper adds (a lever), 0 for none.
 * In the caller's transaction, while the residents stand still. string_no() when it cannot be. Its number.
 */
function nation_war_start(int $a, int $b, string $why, int $now, int $word = 0): int
{
    global $db;
    if (($no = nation_war_bar($a, $b, $now, true)) !== null) {
        string_no($no);
    }
    $seed = "{$a}/{$b}/{$now}";
    $why = $why === '' ? nation_line('war_cause', $seed) : rtrim(substr($why, 0, 90), '. ');
    [, $score] = nation_war_score($a, $b, $now);
    $word > 0 && array_unshift($score, ['Everybody round the Don says that it cannot go on like this', $word]);
    $don = nation_don($a);
    $money = intdiv(min(intdiv(nation_purse($b), 12), 250000), 1000) * 1000;
    $can = ['sorry', ...($money >= 10000 ? ['money'] : []), ...(function_exists('nation_deal_make') && nation_war_deal($a, $b, 'trade') === null ? ['deal'] : [])];
    $kind = $don['temper'] === 'proud' ? 'sorry' : ($don['temper'] === 'sly' && $money >= 10000 ? 'money' : $can[crc32("asks/{$seed}") % count($can)]);
    $ask = ['kind' => $kind, 'money' => $kind === 'money' ? $money : 0];
    $ends = $now + MCC_NWAR_TALK[0] * 3600 + crc32("talk/{$seed}") % ((MCC_NWAR_TALK[1] - MCC_NWAR_TALK[0]) * 3600);
    $homes = string_homes();
    $st = ['why' => $score, 'ask' => $ask, 'dons' => ['a' => $don['name'], 'b' => nation_don($b)['name']], 'homes' => ['a' => $homes[$a], 'b' => $homes[$b]], 'word' => $word, 'at' => []];
    $w = ['a' => $a, 'b' => $b, 'st' => $st];
    $st['yield'] = nation_war_yield($w)[1];
    $id = $db->insert('v4_nation_wars', ['slot' => 'war', 'a' => $a, 'b' => $b, 'phase' => 'talk', 'why' => $why, 'began' => $now, 'ends' => $ends, 'st' => string_pack($st)]);
    unset($GLOBALS['mcc_nation_kept']['war']);
    nation_mark($a, $b, 'war', -10, city_name($a) . ' sent ' . city_name($b) . ' a letter with a date in it', 14);
    nation_log('war', nation_line('war_begins', (string)$id, ['a' => city_name($a), 'b' => city_name($b), 'why' => $why, 'demand' => nation_war_wants($ask)]), $a, $b, 3);
    nation_wake('war', $now);
    return $id;
}

/** What speaks for giving in, in the eyes of the Don who got the letter, and what against. */
function nation_war_yield(array $w): array
{
    [$a, $b, $ask] = [$w['a'], $w['b'], $w['st']['ask']];
    $don = nation_don($b);
    if ($don === null) {
        return [0, []];
    }
    $homes = $w['st']['homes'];
    $anger = nation_cities()[$b]['anger'];
    return nation_war_sum([
        match ($don['temper']) {
            'hot' => ['The Don has torn it up twice', -25], 'proud' => ['The Don does not answer letters like that', -30], 'cold' => ['The Don has put it in a drawer', -5], 'nervy' => ['The Don has read it standing up', 30],
            'kind' => ['The Don would sooner pay than count beds', 15], 'sly' => ['The Don knows a cheap way out when it comes by post', 10], default => ['', 0],
        },
        match ($don['party']) { 'lamp' => ['Their party would give in to spare a window', 10], 'rate' => ['Their party has work to do', 6], 'bell' => ['Their party has rolled its sleeves up', -10], 'gate' => ['Their party has locked the door and is behind it', -4], default => ['', 0] },
        match ($ask['kind']) { 'sorry' => ['It is only a piece of paper', $don['temper'] === 'proud' ? 0 : 8], 'deal' => ['There might even be something in it', 4], default => ['It is a good deal of money', -8] },
        [$homes['a'] >= $homes['b'] ? 'There are more of them' : 'There are more of us', max(-15, min(15, (int)round(20 * ($homes['a'] - $homes['b']) / max(1, $homes['a'] + $homes['b']))))],
        nation_purse($b) < 60000 ? ['There is nothing in the fund to fight with', 8] : ['', 0],
        $anger >= 300 ? ['People are angry enough at home', min(12, intdiv($anger - 200, 30))] : ['', 0],
        ['Nobody likes to be told', -8],
        ['How the Don slept', crc32("yield/{$a}/{$b}/{$don['who']}/{$ask['kind']}") % 13 - 6],
    ]);
}

/* ---- keeping it ---- */

/** The row as it is now. The place of the one war is given up with the peace. */
function nation_war_keep(array $w): void
{
    global $db;
    $db->exec('UPDATE `v4_nation_wars` SET `phase` = ?, `front` = ?, `ends` = ?, `ended` = ?, `how` = ?, `won` = ?, `slot` = IF(? > 0, NULL, `slot`), `st` = ? WHERE `id` = ?', [$w['phase'], $w['front'], $w['ends'], $w['ended'], $w['how'], $w['won'], $w['ended'], string_pack($w['st']), $w['id']]);
    unset($GLOBALS['mcc_nation_kept']['war']);
}

/** More anger in a city, unless a player is Don there. */
function nation_war_anger(int $city, int $by): void
{
    nation_player($city) || nation_anger($city, $by);
}

/** The other side. */
function nation_war_other(string $side): string
{
    return $side === 'a' ? 'b' : 'a';
}

/** One more of something that is counted. */
function nation_war_add(array &$w, string $what, string $key, int $n = 1): void
{
    $w['st'][$what][$key] = ($w['st'][$what][$key] ?? 0) + $n;
}

/** {a} and {b} and the rest of the names, for a line. */
function nation_war_names(array $w): array
{
    return ['a' => city_name($w['a']), 'b' => city_name($w['b'])];
}

/* ---- the clock ---- */

/** One small thing that is due. */
function nation_war_step(int $now): int
{
    $w = nation_war_latest();
    if ($w === null || $w['phase'] === 'over') {
        return nation_war_brew($now);
    }
    if ($w['phase'] === 'peace') {
        return nation_war_after($w, $now);
    }
    if (nation_player($w['a']) || nation_player($w['b'])) {
        return nation_war_over($w, 'player', $now);
    }
    if (nation_war_flood()) {
        return nation_war_over($w, 'flood', $now);
    }
    if (nation_don($w['a']) === null || nation_don($w['b']) === null) {      // between two counts there is nobody for a while; for longer than that there is nobody to go on with it
        if (($w['st']['nobody'] ?? 0) === 0) {
            $w['st']['nobody'] = $now;
            nation_war_keep($w);
        }
        return $now - $w['st']['nobody'] >= 6 * 3600 ? nation_war_over($w, 'nobody', $now) : $now + 1800;
    }
    if (!empty($w['st']['nobody'])) {
        $w['st']['nobody'] = 0;
        nation_war_keep($w);
    }
    if (nation_war_deal($w['a'], $w['b'], 'pact') !== null) {
        return nation_war_over($w, $w['phase'] === 'talk' ? 'calm' : 'even', $now);
    }
    return $w['phase'] === 'talk' ? nation_war_talk($w, $now) : nation_war_on($w, $now);
}

/** The letter lies on the table. */
function nation_war_talk(array $w, int $now): int
{
    global $db;
    [$n, $why] = nation_war_yield($w);
    $w['st']['yield'] = $why;
    if ($now < $w['ends']) {
        nation_war_keep($w);
        return min($w['ends'], $now + 2 * 3600);
    }
    if ($n >= MCC_NWAR_YIELD) {
        return nation_war_over($w, 'gave', $now);
    }
    $w['phase'] = 'war';
    $w['ends'] = $now + MCC_NWAR_LAST[0] * 3600 + crc32("lasts/{$w['id']}") % ((MCC_NWAR_LAST[1] - MCC_NWAR_LAST[0]) * 3600);
    $w['st']['opened'] = $now;
    $w['st']['at'] = ['muster_a' => $now, 'muster_b' => $now, 'buy_a' => $now + 600, 'buy_b' => $now + 900, 'fight' => $now + 3600, 'front' => $now + 3600, 'flee' => $now + 5400, 'work' => $now + 3 * 3600, 'look' => $now + MCC_NWAR_LOOK, 'day' => $now + 86400];
    $db->transaction(function () use ($w): void {
        $n = nation_war_names($w);
        foreach (['trade', 'toll'] as $kind) {
            if (($d = nation_war_deal($w['a'], $w['b'], $kind)) !== null && function_exists('nation_deal_end')) {
                nation_deal_end((int)$d['id'], 'war', "{$n['a']} and {$n['b']} are at war, and what they had signed is lighting a stove.");
            }
        }
        nation_war_keep($w);
        string_pulse_again($w['a'], $w['b']);
        nation_mark($w['a'], $w['b'], 'war', -25, "They went to war over {$w['why']}", 28);
        nation_log('war', nation_line('war_opens', (string)$w['id'], $n), $w['a'], $w['b'], 3);
        nation_war_anger($w['a'], 15);
        nation_war_anger($w['b'], 15);
    });
    return $now + 30;
}

/** The war itself: whatever has waited longest, and when the next thing is due. */
function nation_war_on(array $w, int $now): int
{
    if (abs($w['front']) >= 100) {
        return nation_war_over($w, 'won', $now);
    }
    if ($now >= $w['ends']) {
        return nation_war_over($w, abs($w['front']) >= MCC_NWAR_LEAD ? 'tired' : 'even', $now);
    }
    $at = $w['st']['at'];
    asort($at);
    $what = (string)array_key_first($at);
    if ($at[$what] > $now) {
        return min($at[$what], $w['ends']);
    }
    // its next time first: whatever goes wrong with it, it is not tried again and again
    $w['st']['at'][$what] = $now + match ($what) {
        'muster_a', 'muster_b' => 12 * 3600, 'buy_a', 'buy_b' => MCC_NWAR_BUY[0], 'fight' => MCC_NWAR_FIGHT[0] + crc32("fight/{$w['id']}/{$now}") % (MCC_NWAR_FIGHT[1] - MCC_NWAR_FIGHT[0]), 'front' => 3600,
        'flee' => MCC_NWAR_FLEE[3], 'work' => 1800, 'look' => MCC_NWAR_LOOK, default => 86400,
    };
    nation_war_keep($w);
    match ($what) {
        'muster_a', 'muster_b' => nation_war_muster($w, substr($what, -1), $now),
        'buy_a', 'buy_b' => nation_war_supply($w, substr($what, -1), $now),
        'fight' => nation_war_fights($w, $now),
        'front' => nation_war_moves($w, $now),
        'flee' => nation_war_flee($w, $now),
        'work' => nation_war_work($w, $now),
        'look' => nation_war_look($w, $now),
        default => nation_war_day($w),
    };
    return $now + 30;
}

/** One more day of it. */
function nation_war_day(array $w): void
{
    global $db;
    $db->transaction(function () use ($w): void {
        nation_war_anger(min($w['a'], $w['b']), 25);
        nation_war_anger(max($w['a'], $w['b']), 25);
    });
}

/* ---- the front ---- */

/** Some of those who live in a city, by number and from somewhere in the middle: never the whole of it, however large it is. */
function nation_war_some(int $city, string $seed, int $n): array
{
    global $db;
    $from = (int)$db->value('SELECT MAX(`userid`) FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city], 0);
    $least = (int)$db->value('SELECT MIN(`userid`) FROM `v4_residents` WHERE `state` = 1 AND `home` = ?', [$city], 0);
    $from = $least + crc32($seed) % max(1, $from - $least + 1);
    $ids = array_column($db->all("SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = ? AND `userid` >= ? ORDER BY `userid` LIMIT {$n}", [$city, $from]), 'userid');
    if (count($ids) < $n) {
        array_push($ids, ...array_column($db->all("SELECT `userid` FROM `v4_residents` WHERE `state` = 1 AND `home` = ? AND `userid` < ? ORDER BY `userid` LIMIT " . ($n - count($ids)), [$city, $from]), 'userid'));
    }
    return array_map(intval(...), $ids);
}

/** Those who put their names down: whoever has the temper for it first, nobody kind, and nobody a player counts on. */
function nation_war_muster(array $w, string $side, int $now): void
{
    global $db;
    $city = $w[$side];
    $has = (int)$db->value("SELECT COUNT(*) FROM `v4_nation_war_people` WHERE `war` = ? AND `kind` = 'v' AND `side` = ? AND `state` < 5", [$w['id'], $side], 0);
    $want = min(MCC_NWAR_SIDE, max(3, intdiv((int)$w['st']['homes'][$side], 8))) - $has;
    $ids = $want > 0 ? nation_war_some($city, "muster/{$w['id']}/{$side}/{$now}", 150) : [];
    $who = $ids ? $db->all('SELECT `r`.`userid`, `u`.`gang` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', $ids) . ") AND `r`.`temper` <> 'kind' AND `u`.`user_level` = 0 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0
        AND NOT EXISTS (SELECT 1 FROM `v4_nation_war_people` AS `was` WHERE `was`.`war` = ? AND `was`.`userid` = `r`.`userid`) AND " . nation_war_free() . ' AND ' . act_unmoved_sql() . ' AND ' . nation_war_ok_sql() . ' ORDER BY ' . hall_case_sql('`r`.`temper`', ['hot' => 0, 'proud' => 0, 'cold' => 1, 'sly' => 2, 'nervy' => 3]) . ", CRC32(CONCAT(`r`.`userid`, '/{$w['id']}')) LIMIT {$want}", [$city, $w['id']]) : [];
    $db->transaction(function () use ($db, $w, $side, $city, $who, $has, $now): void {
        foreach ($who as $r) {
            $db->insert('v4_nation_war_people', ['war' => $w['id'], 'userid' => (int)$r['userid'], 'kind' => 'v', 'side' => $side, 'from_city' => $city, 'gang' => (int)$r['gang'], 'at' => $now]);
        }
        if ($has === 0) {
            nation_log('war', nation_line($who ? 'war_muster' : 'war_none', "{$w['id']}/{$side}", ['city' => city_name($city), 'n' => count($who)]), $city, $w[nation_war_other($side)]);
        }
    });
}

/** How many are on their feet on each side: ['a' => n, 'b' => n]. Whoever is out of bed is back, and whoever has moved or gone is not. */
function nation_war_standing(array $w): array
{
    global $db;
    $db->exec("UPDATE `v4_nation_war_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` SET `p`.`state` = IF(`r`.`state` <> 1 OR `r`.`home` <> `p`.`from_city`, 5, IF(`u`.`hospital` > 0 OR `u`.`jail` > 0, 1, 0)) WHERE `p`.`war` = ? AND `p`.`kind` = 'v' AND `p`.`state` < 5", [$w['id']]);
    $n = array_column($db->all("SELECT `side`, COUNT(*) AS `n` FROM `v4_nation_war_people` WHERE `war` = ? AND `kind` = 'v' AND `state` = 0 GROUP BY `side`", [$w['id']]), 'n', 'side');
    return ['a' => (int)($n['a'] ?? 0), 'b' => (int)($n['b'] ?? 0)];
}

/** What pushes the front, in points for a: [sum, [[words, points], ...]]. Ten of them are a step in an hour. */
function nation_war_push(array $w, array $stand): array
{
    $n = nation_war_names($w);
    $of = fn (string $good, string $bad, int $p): array => [$p >= 0 ? strtr($good, ['{x}' => $n['a'], '{y}' => $n['b']]) : strtr($bad, ['{x}' => $n['a'], '{y}' => $n['b']]), $p];
    $part = fn (int $most, int $x, int $y): int => (int)round($most * ($x - $y) / max(1, $x + $y));
    $homes = $w['st']['homes'];
    $anger = array_map(fn (string $s): int => nation_cities()[$w[$s]]['anger'], ['a' => 'a', 'b' => 'b']);
    $trade = fn (int $c): int => ['boom' => 1, 'slump' => -1][big_pulse($c)['state']] ?? 0;
    $has = fn (string $s): int => ($w['st']['stock'][$s] ?? 0) > 0 ? 1 : 0;
    return nation_war_sum([
        $of('More people live in {x}', 'More people live in {y}', $part(16, $homes['a'], $homes['b'])),
        $of('{x} has more of them on their feet', '{y} has more of them on their feet', $part(12, $stand['a'], $stand['b'])),
        $of('{x} has boots and blankets, and {y} has a kind word', '{y} has boots and blankets, and {x} has a kind word', 8 * ($has('a') - $has('b'))),
        $of('They are angrier at their own Don in {y}', 'They are angrier at their own Don in {x}', max(-10, min(10, intdiv($anger['b'] - $anger['a'], 25)))),
        $of('{x} has built for this', '{y} has built for this', city_projects_war($w['a']) - city_projects_war($w['b'])),
        $of('Trade is better in {x}', 'Trade is better in {y}', 4 * ($trade($w['a']) - $trade($w['b']))),
        $of('{x} is close to home, and digs', '{y} is close to home, and digs', -intdiv($w['front'], 8)),
    ]);
}

/** Once an hour: a tenth of what pushes it, the rest of the division by the dice, and three streets of luck either way. */
function nation_war_moves(array $w, int $now): void
{
    global $db;
    $stand = nation_war_standing($w);
    [$sum, $why] = nation_war_push($w, $stand);
    $dice = crc32("front/{$w['id']}/" . intdiv($now, 3600));
    $was = $w['front'];
    $w['front'] = max(-100, min(100, $was + (int)floor(($sum + $dice % 10) / 10) + intdiv($dice, 10) % 7 - 3));
    $w['st']['push'] = $why;
    $w['st']['stand'] = $stand;
    $db->transaction(fn () => nation_war_told($w, $was, $now));
}

/** The front is kept, and the city hears of it when it has got a good deal further than it ever was. */
function nation_war_told(array &$w, int $was, int $now): void
{
    $line = null;
    $lead = $w['front'] > 0 ? 'a' : 'b';
    $far = intdiv(abs($w['front']), 25);
    if ($far > ($w['st']['far'][$lead] ?? 0) && $far < 4) {
        $w['st']['far'][$lead] = $far;
        $place = nation_line('war_places', "{$w['id']}/{$lead}/{$far}");
        $line = nation_line('war_front', "{$w['id']}/{$now}", ['lead' => city_name($w[$lead]), 'back' => city_name($w[nation_war_other($lead)]), 'place' => $place]);
        $w['st']['place'] = $place;
    } elseif (($w['st']['far'] ?? []) !== [] && $was * $w['front'] < 0 && empty($w['st']['middle'])) {
        $w['st']['middle'] = 1;
        $line = nation_line('war_even', "{$w['id']}/{$now}", nation_war_names($w));
    }
    nation_war_keep($w);
    $line !== null && nation_log('war', $line, $w[$lead], $w[nation_war_other($lead)], 2);
}

/** The city buys from its own companies what a front needs. What it has lasts until the next time. */
function nation_war_supply(array $w, string $side, int $now): void
{
    global $db;
    $db->transaction(function () use ($w, $side, $now): void {
        $city = $w[$side];
        $money = min(intdiv(nation_purse($city), MCC_NWAR_BUY[1]), MCC_NWAR_BUY[2]);
        $spent = $money >= 200 ? nation_buys($city, $money, 'blankets, boots and lamp oil', 4) : 0;
        $had = $w['st']['stock'][$side] ?? -1;
        $w['st']['stock'][$side] = $spent;
        nation_war_add($w, 'spent', $side, $spent);
        $w['st']['days'][$side] = array_slice([...($w['st']['days'][$side] ?? []), [$now, $spent]], -4);
        nation_war_keep($w);
        if ($had === -1 || ($spent === 0) !== ($had === 0)) {
            nation_log('war', nation_line($spent > 0 ? 'war_buys' : 'war_bare', "{$w['id']}/{$side}/{$now}", ['city' => city_name($city), 'money' => money_formatter($spent)]), $city, $w[nation_war_other($side)], 1, $spent);
        }
    });
}

/* ---- those who fight ---- */

/** Who is fit to meet somebody: rested, on their feet, in their own city and not on a train. */
function nation_war_fit(array $w): array
{
    global $db;
    $out = ['a' => [], 'b' => []];
    foreach ($db->all("SELECT `p`.`userid`, `p`.`side`, `u`.`level`, `u`.`gang` FROM `v4_nation_war_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`war` = ? AND `p`.`kind` = 'v' AND `p`.`state` < 5 AND `u`.`user_level` = 0 AND `u`.`location` = `p`.`from_city` AND `u`.`hospital` = 0 AND `u`.`jail` = 0
        AND `u`.`energy` >= `u`.`maxenergy` * " . MCC_FIGHT_ENERGY . ' AND `u`.`hp` >= `u`.`maxhp` / 2 AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `t` WHERE `t`.`userid` = `p`.`userid`) ORDER BY CRC32(CONCAT(`p`.`userid`, \'/\', ?))', [$w['id'], (int)$w['st']['at']['fight']]) as $r) {
        $out[$r['side']][(int)$r['userid']] = ['level' => (int)$r['level'], 'gang' => (int)$r['gang']];
    }
    return $out;
}

/** One pair at a time. Whoever is ahead comes over; the others are at home. */
function nation_war_fights(array $w, int $now): void
{
    if (array_sum($w['st']['hurt'] ?? []) >= MCC_NWAR_HURT) {
        return;
    }
    $from = $w['front'] !== 0 ? ($w['front'] > 0 ? 'a' : 'b') : ['a', 'b'][crc32("pairs/{$w['id']}/{$now}") % 2];
    $fit = nation_war_fit($w);
    $pair = nation_war_pair($fit[$from], $fit[nation_war_other($from)]);
    $pair !== null && nation_war_fight($w, $from, $pair[0], $pair[1], $now);
}

/** The first of these and whoever is nearest to them in level among those: [id, id], or null. Not two of one gang, nor of two gangs that have a war of their own: this is not to move a point in it. */
function nation_war_pair(array $these, array $those): ?array
{
    foreach (array_slice($these, 0, 8, true) as $x => $me) {
        uasort($those, fn (array $p, array $q): int => abs($p['level'] - $me['level']) <=> abs($q['level'] - $me['level']));
        foreach (array_slice($those, 0, 5, true) as $y => $them) {
            if (abs($them['level'] - $me['level']) <= MCC_NWAR_LEVELS && !nation_war_same($me['gang'], $them['gang'])) {
                return [$x, $y];
            }
        }
    }
    return null;
}

/** Whether these two are of one gang, or of two that are at war. */
function nation_war_same(int $gang, int $other): bool
{
    global $db;
    return $gang > 0 && $other > 0 && ($gang === $other || $db->value('SELECT 1 FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?) LIMIT 1', [$gang, $other, $other, $gang]) !== null);
}

/** $x of side $from goes over and meets $y, by the rules of any fight between two residents. Everything is asked again now that both are held. */
function nation_war_fight(array &$w, string $from, int $x, int $y, int $now): void
{
    global $db;
    $new = null;
    big_try(function () use ($db, $w, $from, $x, $y, $now, &$new): void {
        $new = null;
        $to = nation_war_other($from);
        [$home, $there] = [$w[$from], $w[$to]];
        if ($db->value("SELECT `phase` FROM `v4_nation_wars` WHERE `id` = ? FOR UPDATE", [$w['id']]) !== 'war') {
            return;
        }
        $users = array_column($db->all('SELECT * FROM `users` WHERE `userid` IN (?, ?) ORDER BY `userid` FOR UPDATE', [min($x, $y), max($x, $y)]), null, 'userid');
        $ok = nation_war_ok([$x, $y]);
        foreach ([$x => $home, $y => $there] as $id => $city) {
            $u = $users[$id] ?? null;
            if ($u === null || !isset($ok[$id])) {           // a player has come to count on them: they are out of it
                $db->exec('UPDATE `v4_nation_war_people` SET `state` = 5 WHERE `war` = ? AND `userid` = ?', [$w['id'], $id]);
                return;
            }
            if ((int)$u['user_level'] !== 0 || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['location'] !== $city || resident_held($id) || string_busy([$id])) {
                return;
            }
        }
        if (nation_war_same((int)$users[$x]['gang'], (int)$users[$y]['gang'])) {
            return;
        }
        $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$there, $x]);
        $out = resident_as(['location' => $there] + $users[$x], fn (): string => resident_fight($x, $y, 'hospitalise'));
        unset($GLOBALS['mcc_resident_fighting']);
        $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$home, $x]);         // whoever carried them brought them home
        if ($out !== 'won' && $out !== 'lost') {
            return;
        }
        $n = $w;
        [$win, $lose] = $out === 'won' ? [$x, $y] : [$y, $x];
        $side = $out === 'won' ? $from : $to;                 // whose people won
        nation_war_add($n, 'wins', $side);
        if ((int)$db->value('SELECT `hospital` FROM `users` WHERE `userid` = ?', [$lose], 0) > 0) {
            nation_war_add($n, 'hurt', nation_war_other($side));
            $db->exec('UPDATE `v4_nation_war_people` SET `state` = 1 WHERE `war` = ? AND `userid` = ?', [$w['id'], $lose]);
        }
        $n['front'] = max(-99, min(99, $w['front'] + ($side === 'a' ? 2 : -2)));
        nation_war_keep($n);
        if (array_sum($n['st']['wins']) % 3 === 1) {
            nation_log('war', nation_line('war_fight', "{$w['id']}/{$x}/{$y}", ['win' => resident_plain((string)$users[$win]['username']), 'lose' => resident_plain((string)$users[$lose]['username']), 'city' => city_name($w[$side]), 'place' => nation_line('war_places', "{$w['id']}/{$now}/{$x}")]), $w[$side], $w[nation_war_other($side)]);
        }
        nation_war_anger($w[nation_war_other($side)], 4);
        $new = $n;
    }, fn () => null);
    $w = $new ?? $w;
}

/* ---- those who leave ---- */

/** Who would have people from $city, and why: city => ['points', 'room' => how many beds are left, 'why', 'toll']. A player is not asked, and nobody goes there. */
function nation_war_hosts(array $w, int $city): array
{
    $out = [];
    $folk = string_homes();
    foreach (hall_state() as $c => $x) {
        if ($c === $w['a'] || $c === $w['b'] || nation_player($c) || act_trouble($c)) {
            continue;                                                    // the last one: one with a fire, a flood or a sickness of its own takes nobody in
        }
        $gates = !empty($w['st']['gates'][$c]);
        $border = function_exists('nation_border') ? nation_border($city, $c) : 'open';
        if ($border === 'shut' && !$gates) {
            continue;
        }
        $don = nation_don($c);
        $in = $w['st']['hosts'][$c] ?? 0;
        $most = string_gate_room($folk[$c] ?? 0, MCC_NWAR_FLEE[1]) * ($gates ? 2 : 1);
        [$n, $why] = nation_war_sum([
            $don === null ? ['Nobody in particular is in charge, and there is a form for this', 2] : match ($don['temper']) {
                'kind' => ['The Don holds doors', 20], 'nervy' => ['The Don has counted them twice', -14], 'hot' => ['The Don was shouted at by the first of them', -8], 'cold' => ['The Don can wait', -5], 'sly' => ['The Don can use a few hands', 4], default => ['', 0],
            },
            match ((string)($don['party'] ?? '')) { 'lamp' => ['Their party has said for years that nobody should be left outside', 15], 'rate' => ['Their party likes more hands', 8], 'gate' => ['Their party is called what it is called', -20], default => ['', 0] },
            ['What ' . city_name($c) . ' thinks of ' . city_name($city), max(-15, min(20, intdiv(nation_tie($c, $city)['score'], 4)))],
            $border === 'toll' ? ['There is a price at the border', -6] : ['', 0],
            $in > 0 ? [number_format($in) . ' of them are in already', -min(25, intdiv(25 * $in, max(1, $most)))] : ['', 0],
            $gates ? ['Somebody has opened the gates, and it would be rude to shut them', 40] : ['', 0],
        ]);
        if ($n >= -5 && $in < $most) {
            $out[$c] = ['points' => $n, 'room' => $most - $in, 'most' => $most, 'why' => $why, 'toll' => $border === 'toll', 'min' => (int)$x['min_level']];
        }
    }
    return $out;
}

/** A few of the losing side pack. One transaction: companies, people, funds, in that order. */
function nation_war_flee(array $w, int $now): void
{
    global $db;
    $back = abs($w['front']);
    $side = $w['front'] > 0 ? 'b' : 'a';
    $city = $w[$side];
    $most = intdiv(min(MCC_NWAR_FLEE[1], max(6, intdiv((int)$w['st']['homes'][$side], 8))) * min(100, $back + 20), 100);
    $n = min(MCC_NWAR_FLEE[2], $most - ($w['st']['fled'][$side] ?? 0));
    if ($back < MCC_NWAR_FLEE[0] || $n <= 0) {
        return;
    }
    $hosts = nation_war_hosts($w, $city);
    if (!$hosts) {
        if (empty($w['st']['no_host'][$side])) {
            $w['st']['no_host'][$side] = 1;
            $db->transaction(function () use ($w, $city, $side): void {
                nation_war_keep($w);
                nation_log('war', nation_line('war_no_host', "{$w['id']}/{$side}", ['city' => city_name($city)]), $city, 0, 2);
                nation_war_anger($city, 20);
            });
        }
        return;
    }
    $some = nation_war_some($city, "leaves/{$w['id']}/{$now}", 80);
    $ids = $some ? array_map(intval(...), array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`userid` IN (' . implode(', ', $some) . ") AND `u`.`user_level` = 0 AND `u`.`location` = ? AND `u`.`hospital` = 0 AND `u`.`jail` = 0 AND NOT EXISTS (SELECT 1 FROM `v3_travel` AS `tr` WHERE `tr`.`userid` = `r`.`userid`)
        AND NOT EXISTS (SELECT 1 FROM `v4_nation_war_people` AS `was` WHERE `was`.`war` = ? AND `was`.`userid` = `r`.`userid`) AND " . nation_war_free() . ' AND ' . act_unmoved_sql() . ' AND ' . nation_war_ok_sql() . ' AND ' . nation_war_rooted_sql() . '
        ORDER BY ' . hall_case_sql('`r`.`temper`', ['nervy' => 0, 'kind' => 1, 'sly' => 1, 'cold' => 2, 'hot' => 3, 'proud' => 4]) . ", CRC32(CONCAT(`r`.`userid`, '/leaves')) LIMIT {$n}", [$city, $w['id']]), 'userid')) : [];
    if (!$ids) {
        return;
    }
    sort($ids);
    $jobs = nation_war_jobs($ids);
    $busy = string_busy($ids);
    $db->transaction(function () use ($db, $w, $ids, $jobs, $busy, $hosts, $city, $side, $now): void {
        $firms = nation_war_firms($jobs);
        $users = nation_war_users($ids);
        $ok = nation_war_ok($ids);
        $came = $fees = [];
        foreach ($ids as $id) {
            $u = $users[$id] ?? null;
            if ($u === null || !isset($ok[$id]) || isset($busy[$id]) || (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['location'] !== $city) {
                continue;
            }
            $to = nation_war_goes($id, (int)$u['level'], $hosts);
            if ($to === 0) {
                continue;
            }
            if ($hosts[$to]['toll'] && (int)$u['money'] >= 40) {
                $toll = min(500, max(20, intdiv((int)$u['money'], 33)));
                $fees[$to] = ($fees[$to] ?? 0) + (resident_pay($id, -$toll, 'toll') ? $toll : 0);
            }
            $hosts[$to]['room']--;
            nation_war_leaves($id, $to, $jobs[$id] ?? 0, $firms);
            $db->insert('v4_nation_war_people', ['war' => $w['id'], 'userid' => $id, 'kind' => 'r', 'side' => $side, 'from_city' => $city, 'to_city' => $to, 'gang' => (int)$u['gang'], 'state' => 1, 'at' => $now, 'next' => $now + 2 * 3600 + crc32("work/{$id}") % 25200]);
            $came[$to] = ($came[$to] ?? 0) + 1;
        }
        if (!$came) {
            return;
        }
        ksort($fees);
        foreach (array_filter($fees) as $c => $n) {
            $db->exec('UPDATE `v4_hall_fund` SET `balance` = `balance` + ? WHERE `city` = ?', [$n, $c]);
        }
        $first = array_sum($w['st']['hosts'] ?? []) === 0;
        nation_war_add($w, 'fled', $side, array_sum($came));
        ksort($came);
        $say = [];
        foreach ($came as $c => $n) {
            $in = $w['st']['hosts'][$c] = ($w['st']['hosts'][$c] ?? 0) + $n;
            if ($in >= 3 && empty($w['st']['thanks'][$c])) {
                $w['st']['thanks'][$c] = 1;
                $say[] = fn () => nation_mark($c, $city, 'refugees', 10, city_name($c) . ' took in people from ' . city_name($city) . ' when it mattered', 21);
            }
            if ($in >= 6 && 4 * $in >= 3 * $hosts[$c]['most'] && empty($w['st']['full'][$c])) {
                $w['st']['full'][$c] = 1;
                $say[] = function () use ($c, $city, $w): void {
                    nation_mark($c, $city, 'refugees', -12, 'There are more people from ' . city_name($city) . ' in ' . city_name($c) . ' than there are beds', 10);
                    nation_log('war', nation_line('war_full', "{$w['id']}/{$c}", ['host' => city_name($c), 'city' => city_name($city)]), $c, $city, 2);
                    nation_war_anger($c, 40);
                };
            }
        }
        nation_war_keep($w);
        $first && nation_log('war', nation_line('war_flee', (string)$w['id'], ['city' => city_name($city), 'host' => city_name((int)array_key_first($came))]), $city, (int)array_key_first($came), 2);
        foreach ($say as $do) {
            $do();
        }
        nation_war_anger($city, array_sum($came));
    });
}

/** Nobody whose company or whose gang is here. As SQL about `r`. */
function nation_war_rooted_sql(): string
{
    return "NOT EXISTS (SELECT 1 FROM `v4_firms` AS `own` WHERE `own`.`owner` = `r`.`userid` AND `own`.`state` <> 'closed') AND NOT EXISTS (SELECT 1 FROM `gangs` AS `led` WHERE `led`.`gangPRESIDENT` = `r`.`userid`)";
}

/** Which of these looks best to one of them, and has a bed: a city, or 0. */
function nation_war_goes(int $id, int $level, array $hosts): int
{
    [$best, $most] = [0, -1000];
    foreach ($hosts as $c => $h) {
        $n = $h['points'] + crc32("goes/{$id}/{$c}") % 30;
        if ($h['room'] > 0 && $level >= $h['min'] && $n > $most) {
            [$best, $most] = [$c, $n];
        }
    }
    return $best;
}

/** Where these have a post with a company of residents: id => company. */
function nation_war_jobs(array $ids): array
{
    global $db;
    return array_map(intval(...), array_column($db->all('SELECT `s`.`userid`, `s`.`firm` FROM `v4_firm_staff` AS `s` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `s`.`firm` WHERE `s`.`userid` IN (' . implode(', ', $ids) . ') AND `f`.`npc` = 1'), 'firm', 'userid'));
}

/** Those companies, held, by number. */
function nation_war_firms(array $jobs): array
{
    $firms = [];
    $all = array_unique($jobs);
    sort($all);
    foreach ($all as $f) {
        $firms[$f] = big_firm($f);
    }
    return $firms;
}

/** These people, held, by number. */
function nation_war_users(array $ids): array
{
    global $db;
    return array_column($db->all('SELECT `userid`, `level`, `location`, `money`, `hospital`, `jail`, `gang` FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') AND `user_level` = 0 ORDER BY `userid` FOR UPDATE'), null, 'userid');
}

/** One of them lives somewhere else from now on, and has left their post. In a transaction that holds them and the company. */
function nation_war_leaves(int $id, int $to, int $firm, array &$firms): void
{
    global $db;
    if ($firm > 0 && ($firms[$firm] ?? null) !== null && ($post = $db->row('SELECT * FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$id, $firm])) !== null) {
        firm_part($firms[$firm], $post);
        firm_save($firms[$firm]);
    }
    $db->exec('UPDATE `users` SET `location` = ? WHERE `userid` = ? AND `user_level` = 0', [$to, $id]);
    $db->exec('UPDATE `v4_residents` SET `home` = ? WHERE `userid` = ?', [$to, $id]);
    resident_hands_moved($id);
}

/** One who has been let in asks for work there, by the rules any of them go by. */
function nation_war_work(array $w, int $now): void
{
    global $db;
    $p = $db->row("SELECT `p`.`userid`, `p`.`to_city`, `u`.`level` FROM `v4_nation_war_people` AS `p` INNER JOIN `users` AS `u` ON `u`.`userid` = `p`.`userid` WHERE `p`.`war` = ? AND `p`.`kind` = 'r' AND `p`.`state` = 1 AND `p`.`next` BETWEEN 1 AND ? ORDER BY `p`.`next`, `p`.`userid` LIMIT 1", [$w['id'], $now]);
    if ($p === null) {
        return;
    }
    $db->exec('UPDATE `v4_nation_war_people` SET `next` = 0 WHERE `war` = ? AND `userid` = ?', [$w['id'], (int)$p['userid']]);
    if ($db->value('SELECT 1 FROM `v4_residents` WHERE `userid` = ? AND `state` = 1 AND `home` = ?', [(int)$p['userid'], (int)$p['to_city']]) !== null) {
        big_try(fn () => resident_firm_ask((int)$p['userid'], (int)$p['level'], (int)$p['to_city']), fn () => null);
    }
}

/* ---- enough ---- */

/** How many players have signed for peace. */
function nation_war_signs(int $war): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_nation_war_signs` WHERE `war` = ?', [$war], 0);
}

/** What speaks for stopping, and what against: [points, why]. At MCC_NWAR_TIRED they stop, on even terms. One small query. */
function nation_war_tired(array $w, int $signs, int $now): array
{
    global $db;
    $gov = (string)$db->value('SELECT `party` FROM `v4_hall_gov` WHERE `week` = ? AND `state` = 1 ORDER BY `id` DESC LIMIT 1', [turf_week()], '');
    $hurt = array_sum($w['st']['hurt'] ?? []);
    $anger = nation_cities()[$w['a']]['anger'] + nation_cities()[$w['b']]['anger'];
    $temper = array_sum(array_map(fn (int $c): int => ['hot' => -8, 'proud' => -6, 'nervy' => 6, 'kind' => 8][nation_don($c)['temper'] ?? ''] ?? 0, [$w['a'], $w['b']]));
    return nation_war_sum([
        ['It has gone on for some time', min(30, 8 * intdiv(max(0, $now - ($w['st']['opened'] ?? $now)), 86400))],
        [number_format($hurt) . ' have been hurt', min(12, intdiv($hurt, 2))],
        ['People at home have had enough', max(0, min(20, intdiv($anger - 300, 20)))],
        [$temper < 0 ? 'Neither Don likes to be the first to stop' : 'The Dons would both like to stop', $temper],
        $gov === '' ? ['There is no government to put them at a table', -5] : ['The government has put them at a table', ['lamp' => 15, 'rate' => 12, 'bell' => 6, 'gate' => 5][$gov] ?? 9],
        abs($w['front']) < MCC_NWAR_LEAD ? ['Nobody is winning', 10] : (abs($w['front']) >= 60 ? ['One of them can see the end of it', -15] : ['', 0]),
        [number_format($signs) . ' in the city have signed for peace', min(MCC_NWAR_SIGNS, $signs)],
        !empty($w['st']['host']) ? [city_name((int)$w['st']['host']) . ' has offered a table and a pot of tea', MCC_NWAR_TABLE] : ['', 0],
        !empty($w['st']['letter']) ? ['Both have found a form of words on the doormat', 2 * MCC_NWAR_TIRED] : ['', 0],
    ]);
}

/** Four times a day somebody asks both of them. */
function nation_war_look(array $w, int $now): void
{
    [$n, $why] = nation_war_tired($w, nation_war_signs($w['id']), $now);
    $w['st']['tired'] = $why;
    nation_war_keep($w);
    if ($n >= MCC_NWAR_TIRED) {
        nation_war_over($w, 'even', $now);
    }
}

/* ---- the peace ---- */

/**
 * It is over, and this is what it comes to. $how: gave (the letter was answered), calm (it was taken back), won (to the end of the line), tired (out of days, and somebody well ahead), even (nobody won), and at once and without terms:
 * player (one has the office now), nobody (there is nobody in an office), flood, stop. Once, whoever gets here first. In one transaction.
 */
function nation_war_over(array $w, string $how, int $now): int
{
    global $db;
    $over = $db->transaction(function () use ($db, $w, $how, $now): bool {
        if ($db->value('SELECT 1 FROM `v4_nation_wars` WHERE `id` = ? AND `ended` = 0 FOR UPDATE', [$w['id']]) === null) {
            return false;
        }
        $n = nation_war_names($w);
        $w = ['phase' => 'peace', 'ended' => $now, 'ends' => $now + MCC_NWAR_HOME, 'how' => $how] + $w;
        $terms = [];
        $say = [];
        if ($how === 'gave') {
            $w['won'] = $w['a'];
            $terms[] = nation_war_given($w, $say);
        } elseif ($how === 'won' || $how === 'tired') {
            $side = $w['front'] > 0 ? 'a' : 'b';
            $w['won'] = $w[$side];
            $n += ['win' => city_name($w[$side]), 'lose' => city_name($w[nation_war_other($side)])];
            $terms = nation_war_terms($w, $how, $side, $n, $now, $say);
        } elseif ($how === 'even') {
            $terms[] = 'Both go home, and nobody pays';
            $say[] = fn () => nation_mark($w['a'], $w['b'], 'peace', -8, "{$n['a']} and {$n['b']} signed a peace that neither of them has read", 14);
        } else {
            $terms[] = $how === 'calm' ? 'The letter never happened' : 'Everybody goes home, and nobody owes anybody anything';
        }
        $w['st']['terms'] = $terms;
        $db->exec("UPDATE `v4_nation_war_people` SET `state` = 5 WHERE `war` = ? AND `kind` = 'v' AND `state` < 5", [$w['id']]);
        $soon = $how === 'stop' ? 12 * 3600 : MCC_NWAR_HOME - 86400;
        $db->exec("UPDATE `v4_nation_war_people` SET `next` = ? + CRC32(CONCAT(`userid`, '/home')) % ? WHERE `war` = ? AND `kind` = 'r' AND `state` = 1", [$now + 3600, $soon, $w['id']]);
        $said = ['gave' => 'gave', 'calm' => 'calm', 'won' => 'won', 'tired' => 'tired', 'even' => 'truce', 'player' => 'player', 'nobody' => 'nobody', 'flood' => 'flood', 'stop' => 'stop'][$how];
        $said = in_array($how, ['stop', 'player', 'nobody', 'flood'], true) && empty($w['st']['opened']) ? 'calm' : $said;
        nation_war_keep($w);
        string_pulse_again($w['a'], $w['b']);
        foreach ($say as $do) {
            $do();
        }
        nation_log('war', nation_line("war_{$said}", (string)$w['id'], $n + ['demand' => nation_war_wants($w['st']['ask'])]), $w['won'] ?: $w['a'], $w['won'] === $w['b'] ? $w['a'] : $w['b'], 3);
        foreach (['a', 'b'] as $s) {                          // people are glad it is over, and those who lost less so
            $how !== 'player' && !empty($w['st']['opened']) && nation_war_anger($w[$s], $w['won'] === 0 || $w['won'] === $w[$s] ? -30 : ($how === 'won' ? 60 : 20));
        }
        return true;
    });
    return $over ? $now + 60 : $now + 300;
}

/** What was asked for in the letter is given. The term, in words. $say: what is done once the row is kept. */
function nation_war_given(array &$w, array &$say): string
{
    [$a, $b, $ask, $n] = [$w['a'], $w['b'], $w['st']['ask'], nation_war_names($w)];
    if ($ask['kind'] === 'money' && nation_pays($b, $a, $money = min((int)$ask['money'], nation_room($b)))) {
        $w['st']['paid'] = $w['st']['ask']['money'] = $money;     // what is said of it is what was paid
        $term = "{$n['b']} has paid {$n['a']} " . money_formatter($money);
    } elseif ($ask['kind'] === 'deal' && function_exists('nation_deal_make')) {
        $say[] = fn () => nation_deal_make('trade', $a, $b, 0, 7.0, nation_line('war_deal', (string)$w['id'], $n), $w['ended']);
        $term = "{$n['b']} has signed a trade deal with {$n['a']}";
    } else {
        $w['st']['ask'] = ['kind' => 'sorry', 'money' => 0];       // the fund had other plans, and paper is cheap
        $term = "{$n['b']} has said sorry to {$n['a']}, in writing";
    }
    $say[] = function () use ($a, $b, $n): void {
        sway_give((int)(nation_don($a)['who'] ?? 0), 5);
        sway_give((int)(nation_don($b)['who'] ?? 0), -4);
        nation_mark($a, $b, 'peace', 12, "{$n['b']} gave {$n['a']} what it wanted, and nobody was hurt", 14);
        nation_war_anger($b, 30);
    };
    return $term;
}

/** What the loser of a war puts its name to: [term in words, ...]. No more than a tenth of what it has goes in a day, supplies counted, and the rest is a debt. */
function nation_war_terms(array &$w, string $how, string $side, array $n, int $now, array &$say): array
{
    [$percent, $most, $days, $clout] = MCC_NWAR_PAYS[$how];
    $under = nation_war_other($side);
    [$win, $lose] = [$w[$side], $w[$under]];
    $purse = nation_purse($lose);
    $sum = min($most, intdiv($purse * $percent, 100));
    $pay = min($sum, nation_room($lose));
    $terms = ["{$n['lose']} has said sorry, in writing"];
    if ($pay > 0 && nation_pays($lose, $win, $pay)) {
        $w['st']['paid'] = $pay;
        $terms[] = "{$n['lose']} has paid {$n['win']} " . money_formatter($pay);
    } else {
        $pay = 0;
    }
    $owes = $sum - $pay;
    if ($owes >= 1000 && function_exists('nation_deal_make') && nation_war_deal($lose, $win, 'debt') === null) {
        $w['st']['owes'] = $owes;
        $terms[] = "{$n['lose']} owes {$n['win']} another " . money_formatter($owes);
        $say[] = fn () => nation_deal_make('debt', $lose, $win, $owes, (float)$days, nation_line('war_debt', (string)$w['id'], $n), $now);
    }
    if ($how === 'won' && function_exists('nation_deal_make') && nation_war_deal($lose, $win, 'shut') === null) {
        $terms[] = "{$n['lose']} has shut its border to {$n['win']} for five days";
        $say[] = fn () => nation_deal_make('shut', $lose, $win, 0, 5.0, nation_line('war_sulk', (string)$w['id'], $n), $now);
    }
    $say[] = function () use ($win, $lose, $n, $how, $clout): void {
        sway_give((int)(nation_don($win)['who'] ?? 0), $clout);
        sway_give((int)(nation_don($lose)['who'] ?? 0), -$clout);
        nation_mark($win, $lose, 'peace', $how === 'won' ? -25 : -14, "{$n['lose']} lost a war to {$n['win']}, and has kept the bill", $how === 'won' ? 30 : 21);
    };
    if ($how === 'won') {
        $w['st']['fall'] = [$lose, (int)(nation_don($lose)['who'] ?? 0), $now + 6 * 3600 + crc32("fall/{$w['id']}") % 43200];        // somebody will ask whose idea it was
    }
    return $terms;
}

/** After the peace: somebody asks whose idea it was, and people go home, a few at a time. When everybody has made up their mind, it is history. */
function nation_war_after(array $w, int $now): int
{
    global $db;
    if (isset($w['st']['fall']) && $w['st']['fall'][2] <= $now) {
        [$city, $don] = $w['st']['fall'];
        unset($w['st']['fall']);
        nation_war_keep($w);
        nation_war_falls($w, (int)$city, (int)$don, $now);
        return $now + 30;
    }
    if ($now < $w['ends'] + 86400 && nation_war_flood()) {
        return $now + 6 * 3600;                               // nobody buys a ticket now
    }
    $ids = array_map(intval(...), array_column($db->all("SELECT `userid` FROM `v4_nation_war_people` WHERE `war` = ? AND `kind` = 'r' AND `state` = 1 AND `next` <= ? ORDER BY `next`, `userid` LIMIT " . MCC_NWAR_FLEE[2], [$w['id'], $now]), 'userid'));
    if ($ids) {
        nation_war_back($w, $ids, $now);
        return $now + 30;
    }
    $next = (int)$db->value("SELECT MIN(`next`) FROM `v4_nation_war_people` WHERE `war` = ? AND `kind` = 'r' AND `state` = 1", [$w['id']], 0);
    $next = isset($w['st']['fall']) ? min($next ?: PHP_INT_MAX, $w['st']['fall'][2]) : $next;
    if ($next > 0) {
        return max($now + 60, $next);
    }
    $db->transaction(function () use ($db, $w): void {
        if ($db->exec("UPDATE `v4_nation_wars` SET `phase` = 'over' WHERE `id` = ? AND `phase` = 'peace'", [$w['id']]) !== 1) {
            return;
        }
        $fled = array_filter($w['st']['fled'] ?? []);
        if ($fled) {
            $city = $w[(string)array_search(max($fled), $fled, true)];
            $stay = $w['st']['stayed'] ?? 0;
            nation_log('war', nation_line($stay > 0 ? 'war_home' : 'war_all_home', (string)$w['id'], ['city' => city_name($city), 'n' => number_format($stay)]), $city, 0, 2);
        }
    });
    unset($GLOBALS['mcc_nation_kept']['war']);
    return $now + MCC_NWAR_LOOK;
}

/** The Don who lost badly is asked about it, by the ordinary odds of any scandal. Not one a player stands behind, nor when it could bring down a government with a player in it. */
function nation_war_falls(array $w, int $city, int $don, int $now): void
{
    global $db;
    $db->transaction(function () use ($db, $w, $city, $don, $now): void {
        if (string_scandal_bar(['city' => $city], true) !== null || ($t = string_don($city, true)) === null || (int)$t['userid'] !== $don) {
            return;
        }
        hall_scandal($t, $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$don]), $now);
    });
    hall_state(true);
}

/** Home or not. Whoever has moved since of their own accord is left alone. */
function nation_war_back(array $w, array $ids, int $now): void
{
    global $db;
    sort($ids);
    $jobs = nation_war_jobs($ids);
    $busy = string_busy($ids);
    $in = implode(', ', $ids);
    $pull = array_flip(array_map(intval(...), [...array_column($db->all("SELECT `owner` FROM `v4_firms` WHERE `owner` IN ({$in}) AND `state` <> 'closed'"), 'owner'), ...array_column($db->all("SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangPRESIDENT` IN ({$in})"), 'gangPRESIDENT')]));
    $db->transaction(function () use ($db, $w, $ids, $in, $jobs, $busy, $pull, $now): void {
        $firms = nation_war_firms($jobs);
        $users = nation_war_users($ids);
        $ok = nation_war_ok($ids);
        foreach ($db->all("SELECT `p`.*, `r`.`home`, `r`.`state` AS `here` FROM `v4_nation_war_people` AS `p` LEFT JOIN `v4_residents` AS `r` ON `r`.`userid` = `p`.`userid` WHERE `p`.`war` = ? AND `p`.`userid` IN ({$in}) AND `p`.`state` = 1 ORDER BY `p`.`userid`", [$w['id']]) as $p) {
            [$id, $c, $from] = [(int)$p['userid'], (int)$p['to_city'], (int)$p['from_city']];
            $u = $users[$id] ?? null;
            $over = fn (int $state): int => $db->exec('UPDATE `v4_nation_war_people` SET `state` = ? WHERE `war` = ? AND `userid` = ?', [$state, $w['id'], $id]);
            if ($u === null || (int)$p['here'] !== 1 || (int)$p['home'] !== $c) {
                $over(7);
                continue;
            }
            $away = (int)$u['hospital'] > 0 || (int)$u['jail'] > 0 || (int)$u['location'] !== $c || isset($busy[$id]);
            if ($away && $now < $w['ends'] + 86400) {
                $db->exec('UPDATE `v4_nation_war_people` SET `next` = ? WHERE `war` = ? AND `userid` = ?', [$now + 3600, $w['id'], $id]);
                continue;
            }
            $stays = isset($pull[$id]) ? 100 : (isset($jobs[$id]) ? 40 : 15);       // somebody with a company there, with a post, or with neither
            if ($away || !isset($ok[$id]) || crc32("stays/{$w['id']}/{$id}") % 100 < $stays) {
                $over(6);
                $w['st']['stayed'] = ($w['st']['stayed'] ?? 0) + 1;
                continue;
            }
            nation_war_leaves($id, $from, $jobs[$id] ?? 0, $firms);
            $over(5);
            $w['st']['home'] = ($w['st']['home'] ?? 0) + 1;
        }
        nation_war_keep($w);
    });
}

/** One who leaves the union for good leaves its wars. */
resident_on_depart(function (int $id): void {
    global $db;
    $db->exec('DELETE FROM `v4_nation_war_people` WHERE `userid` = ?', [$id]);
});

/* ---- what it does to the rest ---- */

/** For trade in a city: [[words, points], ...]. */
function nation_war_trade(int $city): array
{
    $w = nation_war_latest();
    if ($w === null || $w['phase'] === 'over' || !in_array($city, [$w['a'], $w['b']], true) || nation_player($city)) {      // whoever is a player and has the office now did not lose it
        return [];
    }
    $them = city_name($city === $w['a'] ? $w['b'] : $w['a']);
    return match (true) {
        $w['phase'] === 'talk' => [["A letter from or to {$them} has everybody counting tins", -4]],
        $w['phase'] === 'war' => [["There is a war on with {$them}, and the road is full of boots", -16]],
        in_array($w['how'], ['won', 'tired'], true) && $w['won'] !== $city => [["The war with {$them} was lost, and the windows have to be paid for", -8]],
        default => [],
    };
}

/** What is so between two cities at the moment. */
function nation_war_live(): array
{
    $w = nation_war();
    return $w === null ? [] : [[$w['a'], $w['b'], $w['phase'] === 'talk' ? 'There is a letter on the table with a date in it' : 'They are at war', $w['phase'] === 'talk' ? -12 : -40]];
}

/* ---- what it looks like ---- */

/** What is written on the card of a war: the facts both pages have in common. */
function nation_war_facts(array $w): array
{
    $n = nation_war_names($w);
    $st = $w['st'];
    $facts = [];
    foreach (['a', 'b'] as $s) {
        isset($st['hurt'][$s]) && $facts[] = ["Hurt, of {$n[$s]}", number_format($st['hurt'][$s])];
        ($st['fled'][$s] ?? 0) > 0 && $facts[] = ["Have left {$n[$s]}", number_format($st['fled'][$s])];
        ($st['spent'][$s] ?? 0) > 0 && $facts[] = ["Supplies bought by {$n[$s]}", money_formatter((int)$st['spent'][$s])];
    }
    return $facts;
}

/** What is going on. Three queries, or the four kept ones when there is no war. */
function nation_war_cards(bool $staff): array
{
    global $db;
    $w = nation_war_latest();
    if ($w === null || $w['phase'] === 'over') {
        return $staff ? nation_war_card_none() : [];
    }
    $n = nation_war_names($w);
    $st = $w['st'];
    $id = ['id' => $w['id']];
    if ($w['phase'] === 'peace') {
        $fled = array_sum($st['fled'] ?? []);
        $left = $fled - ($st['home'] ?? 0) - ($st['stayed'] ?? 0);
        return [['id' => $w['id'], 'at' => 'war', 'title' => "Peace between {$n['a']} and {$n['b']}", 'tag' => 'Peace', 'tone' => 'good', 'cities' => [$w['a'], $w['b']], 'when' => $w['ended'], 'why' => [],
            'line' => implode('. ', $st['terms'] ?? []) . '.' . ($left > 0 ? ' Those who left have a few days to decide where they live.' : ''),
            'facts' => [...nation_war_facts($w), ...($fled > 0 ? [['Home again', number_format($st['home'] ?? 0)], ['Staying where they are', number_format($st['stayed'] ?? 0)]] : [])],
            'list' => nation_war_beds($st)]];
    }
    $card = ['id' => $w['id'], 'at' => 'war', 'cities' => [$w['a'], $w['b']], 'when' => $w['ends'], 'levers' => $staff ? [
        ['war_peace', $id, $w['phase'] === 'talk' ? 'Have the letter taken back' : 'Send both a form of words'], ...($w['phase'] === 'war' ? [['war_tip', ['a' => $w['a']], "Help {$n['a']} along"], ['war_tip', ['a' => $w['b']], "Help {$n['b']} along"], ['war_end', $id, 'End it now']] : [])] : []];
    if ($w['phase'] === 'talk') {
        [$sum] = nation_war_sum($st['yield'] ?? []);
        return [$card + ['title' => "{$n['a']} wants a word with {$n['b']}", 'tag' => 'A letter with a date in it', 'tone' => 'bad', 'line' => "The matter is {$w['why']}. {$n['a']} asks for " . nation_war_wants($st['ask']) . ". If {$n['b']} does not give in by the date, it is war." . ($staff ? ' It gives in at ' . MCC_NWAR_YIELD . " points, and stands at {$sum}." : ''),
            'why' => $staff ? $st['yield'] ?? [] : nation_war_reasons($w, false), 'facts' => [["Don of {$n['a']}", $st['dons']['a']], ["Don of {$n['b']}", $st['dons']['b']], ...($staff && $st['word'] > 0 ? [['The reason you gave them', $st['word'] . ' points']] : [])], 'says' => [['peace_sign', $id, 'Sign for peace']]]];
    }
    $signs = nation_war_signs($w['id']);
    $lead = $w['front'] > 0 ? 'a' : 'b';
    $ahead = $w['front'] === 0 ? 'The front runs down the middle.' : (abs($w['front']) < MCC_NWAR_LEAD ? "{$n[$lead]} is a street or two ahead." : (abs($w['front']) < 60 ? "{$n[$lead]} is well ahead" : "{$n[nation_war_other($lead)]} has its back to the wall") . (isset($st['place']) ? ", and holds {$st['place']}." : '.'));
    $ahead = abs($w['front']) >= 60 && isset($st['place']) ? "{$n[nation_war_other($lead)]} has its back to the wall." : $ahead;
    return [$card + ['title' => "{$n['a']} and {$n['b']} are at war", 'tag' => 'War', 'tone' => 'bad', 'line' => "The matter was {$w['why']}. {$ahead} It ends when one of them is through, when both have had enough, or when the days run out.",
        'bar' => ['left' => $n['a'], 'right' => $n['b'], 'at' => max(0, min(100, 50 + intdiv($w['front'], 2)))], 'why' => $st['push'] ?? nation_war_reasons($w, $staff),
        'facts' => [["On their feet for {$n['a']}", number_format($st['stand']['a'] ?? 0)], ["On their feet for {$n['b']}", number_format($st['stand']['b'] ?? 0)], ...nation_war_facts($w), ['Players who have signed for peace', number_format($signs)],
            ...(!empty($st['host']) ? [['Offers a table', city_name((int)$st['host'])]] : []), ...($staff ? [['Points towards a truce, of ' . MCC_NWAR_TIRED, (string)nation_war_sum($st['tired'] ?? [])[0]], ['The front, from -100 to 100', (string)$w['front']]] : [])],
        'list' => nation_war_beds($st), 'says' => [['peace_sign', $id, 'Sign for peace'], ['peace_table', $id, 'Offer a table for the talks']]]];
}

/**
 * Why the letter was sent, for a card. The room has all of it. Everybody else has what spoke for it, as parts of a hundred, and the same for every war: that somebody asked for this one (the first line then, see nation_war_start()),
 * and that the rest would not have been enough, is in none of it. Nothing public reads st['why'] by itself.
 */
function nation_war_reasons(array $w, bool $staff): array
{
    $why = $w['st']['why'] ?? [];
    if ($staff) {
        return $why;
    }
    $why = array_values(array_filter(array_slice($why, ($w['st']['word'] ?? 0) > 0 ? 1 : 0), fn (array $y): bool => $y[1] > 0));
    $sum = array_sum(array_column($why, 1));
    return $sum > 0 ? array_map(fn (array $y): array => [$y[0], max(1, intdiv($y[1] * 100, $sum))], $why) : [['The matter was ' . $w['why'], 100]];
}

/** Who has taken in how many: for a card's list. */
function nation_war_beds(array $st): array
{
    $in = array_filter($st['hosts'] ?? []);
    arsort($in);
    return array_map(fn (int $c, int $n): array => [city_name($c), number_format($n) . ($n === 1 ? ' has' : ' have') . ' been let in'], array_keys($in), $in);
}

/** For the administrator when there is none: who is nearest to one, and what keeps them. */
function nation_war_card_none(): array
{
    $now = time();
    $rest = (nation_war_latest()['ended'] ?? 0) + MCC_NWAR_REST;
    $near = nation_war_keen($now, 0)[0] ?? null;
    if ($near === null) {
        return [];
    }
    [$n, $a, $b, $why] = $near;
    return [['at' => 'war', 'title' => city_name($a) . ' is nearest to a war, with ' . city_name($b), 'tag' => 'No war', 'cities' => [$a, $b], 'when' => $rest > $now ? $rest : 0, 'why' => $why,
        'line' => 'A Don sends a letter at ' . MCC_NWAR_SCORE . " points, after two days of cold war. This one stands at {$n}." . ($rest > $now ? ' Everybody is still getting over the last one.' : '')]];
}

/** What is over, the latest first. One query. */
function nation_war_past(bool $staff): array
{
    global $db;
    $out = [];
    foreach ($db->all("SELECT * FROM `v4_nation_wars` WHERE `phase` = 'over' ORDER BY `id` DESC LIMIT 12") as $w) {
        $w = nation_war_unpack($w);
        $n = nation_war_names($w);
        $st = $w['st'];
        $won = $w['won'] > 0 ? city_name($w['won']) : '';
        $out[] = ['id' => $w['id'], 'at' => 'war', 'title' => "{$n['a']} and {$n['b']}", 'tone' => $w['how'] === 'gave' || $w['how'] === 'calm' ? 'good' : 'even', 'cities' => [$w['a'], $w['b']], 'when' => $w['ended'],
            'tag' => match ($w['how']) { 'gave' => 'Gave in', 'calm' => 'Taken back', 'won' => "{$won} won", 'tired' => "{$won} was ahead", 'even' => 'A draw', default => empty($st['opened']) ? 'Taken back' : 'Called off' },
            'line' => "The matter was {$w['why']}. " . implode('. ', $st['terms'] ?? []) . '.', 'facts' => [...nation_war_facts($w), ...(array_sum($st['fled'] ?? []) > 0 ? [['Never went back', number_format($st['stayed'] ?? 0)]] : [])],
            'why' => nation_war_reasons($w, $staff)];
    }
    return $out;
}

nation_part('war', ['step' => nation_war_step(...), 'cards' => nation_war_cards(...), 'past' => nation_war_past(...), 'trade' => nation_war_trade(...), 'live' => nation_war_live(...)]);

/* ---- levers ---- */

/** The war that is on, with its row held when it matters, or null. */
function nation_war_held(bool $lock): ?array
{
    global $db;
    if (!$lock) {
        return nation_war();
    }
    $w = $db->row('SELECT * FROM `v4_nation_wars` WHERE `ended` = 0 ORDER BY `id` DESC LIMIT 1 FOR UPDATE');
    return $w === null ? null : nation_war_unpack($w);
}

/** Why nothing can be done to the war with this number, or null. $id 0: whichever is on. */
function nation_war_no(int $id, bool $lock, string $phase = ''): ?string
{
    $w = nation_war_held($lock);
    if ($w === null || ($id > 0 && $w['id'] !== $id)) {
        return 'That war is over.';
    }
    if ($phase !== '' && $w['phase'] !== $phase) {
        return 'They have not started yet.';
    }
    return nation_player($w['a']) || nation_player($w['b']) ? 'A player is Don of one of them now, and there will be peace in a minute.' : null;
}

nation_lever('war_start', ['at' => 'war', 'name' => 'Start a war', 'heavy' => true, 'takes' => ['a' => 'city', 'b' => 'city'],
    'line' => 'The first city sends the second a letter with a date in it. The second may give in; if not, two to four days of war. It costs both of them trade, money and patience, and somebody will be hurt.',
    'bar' => fn (array $x, bool $lock): ?string => nation_war_bar($x['a'], $x['b'], null, $lock),
    'plan' => function (array $x): array {
        [$n, $why] = nation_war_score($x['a'], $x['b'], time());
        [$a, $b] = [city_name($x['a']), city_name($x['b'])];
        $homes = string_homes();
        return [number_format($homes[$x['a']] ?? 0) . " residents live in {$a} and " . number_format($homes[$x['b']] ?? 0) . " in {$b}. Up to " . MCC_NWAR_SIDE . ' of each will fight, and some will see a hospital.',
            "The Don of {$a} has {$n} points of their own for it, and it takes " . MCC_NWAR_SCORE . ($n < MCC_NWAR_SCORE ? '. You give them the rest.' : '. All they want is a nod.') . ($why ? ' What weighs most: ' . lcfirst($why[0][0]) . '.' : ''),
            'Whoever loses pays for it out of the fund, and some of their people will live elsewhere for a while. No player loses anything. After it there is no other war for six days.'];
    },
    'do' => function (array $x, int $staff, int $now): string {
        nation_war_start($x['a'], $x['b'], '', $now, max(MCC_NWAR_WORD, MCC_NWAR_SCORE + 5 - nation_war_score($x['a'], $x['b'], $now)[0]));
        return city_name($x['a']) . ' has sent the letter. ' . city_name($x['b']) . ' has until ' . date('l, H:i', nation_war()['ends']) . ' to answer it.';
    }]);

nation_lever('war_tip', ['at' => 'war', 'name' => 'Tip the front', 'takes' => ['a' => 'city'], 'line' => 'Twelve points for one side, once in six hours. It cannot win the war for anybody.',
    'bar' => function (array $x, bool $lock): ?string {
        if (($no = nation_war_no(0, $lock, 'war')) !== null) {
            return $no;
        }
        $w = nation_war_held($lock);
        return match (true) {
            !in_array($x['a'], [$w['a'], $w['b']], true) => 'That city is not in it.', ($w['st']['tipped'] ?? 0) > time() - 6 * 3600 => 'They have had help a moment ago. Another bridge would be noticed.',
            ($x['a'] === $w['a'] ? $w['front'] : -$w['front']) >= 90 => 'They are as good as through already.', default => null,
        };
    },
    'do' => function (array $x, int $staff, int $now): string {
        $w = nation_war_held(true);
        $a = $x['a'] === $w['a'];
        $was = $w['front'];
        $w['front'] = $a ? min(90, $was + 12) : max(-90, $was - 12);
        $w['st']['tipped'] = $now;
        nation_war_told($w, $was, $now);
        nation_log('war', nation_line('war_boots', "{$w['id']}/{$now}", ['city' => city_name($x['a']), 'other' => city_name($a ? $w['b'] : $w['a'])]), $x['a'], $a ? $w['b'] : $w['a']);
        return 'The front has moved from ' . $was . ' to ' . $w['front'] . '.';
    }]);

nation_lever('war_peace', ['at' => 'war', 'name' => 'Send a peace', 'takes' => ['id' => 'hidden'], 'line' => 'Before the first day of war the letter is taken back, and nobody pays. After that both sides find a form of words on the doormat, and sign it within the hour, on even terms. Then there is no war anywhere for six days.',
    'bar' => fn (array $x, bool $lock): ?string => nation_war_no($x['id'], $lock) ?? (!empty(nation_war_held($lock)['st']['letter']) ? 'They have it already, and are reading it.' : null),
    'do' => function (array $x, int $staff, int $now): string {
        $w = nation_war_held(true);
        if ($w['phase'] === 'talk') {
            nation_war_over($w, 'calm', $now);
            return 'The letter has been taken back.';
        }
        $w['st']['letter'] = 1;
        $w['st']['at']['look'] = $now + 2700;
        nation_war_keep($w);
        nation_log('war', nation_line('war_letter', (string)$w['id'], nation_war_names($w)), $w['a'], $w['b'], 2);
        nation_wake('war', $now);
        return 'Both have it. Somebody will ask them within the hour.';
    }]);

nation_lever('war_gates', ['at' => 'war', 'name' => 'Open the gates to refugees', 'takes' => ['a' => 'city'], 'line' => 'A city takes in people from the losing side, whatever its Don thinks of it, and twice as many as it has beds for. The people there may mind.',
    'bar' => function (array $x, bool $lock): ?string {
        $w = nation_war_held($lock);
        return match (true) {
            $w === null || $w['phase'] !== 'war' => 'Nobody is on the road.', in_array($x['a'], [$w['a'], $w['b']], true) => 'That city is in the war.',
            nation_player($x['a']) => 'A player is Don there, and the gates are theirs.', !empty($w['st']['gates'][$x['a']]) => 'They are open already.', default => null,
        };
    },
    'do' => function (array $x, int $staff, int $now): string {
        $w = nation_war_held(true);
        $w['st']['gates'][$x['a']] = 1;
        nation_war_keep($w);
        nation_log('war', nation_line('war_gates', "{$w['id']}/{$x['a']}", ['city' => city_name($x['a'])]), $x['a'], 0, 2);
        return 'The gates of ' . city_name($x['a']) . ' are open. Whoever has to leave will hear of it.';
    }]);

nation_lever('war_end', ['at' => 'war', 'name' => 'End it now', 'heavy' => true, 'takes' => ['id' => 'hidden'], 'line' => 'No terms and no winner. Everybody goes home today, and what has happened has happened.',
    'bar' => fn (array $x, bool $lock): ?string => nation_war_no($x['id'], $lock),
    'plan' => fn (array $x): array => ['Nobody pays, nobody has won, and nobody is asked whose idea it was.', 'The two cities will still remember that they went to war, for a month.'],
    'do' => function (array $x, int $staff, int $now): string {
        nation_war_over(nation_war_held(true), 'stop', $now);
        nation_wake('war', $now);
        return 'It is over. Everybody has been sent home.';
    }]);

/* ---- what a player can say ---- */

nation_say('peace_sign', ['at' => 'war', 'name' => 'Sign for peace', 'takes' => ['id' => 'hidden'], 'who' => 'all', 'line' => 'One name each, and it is free. It counts a little when somebody asks the two of them whether they have had enough.',
    'bar' => function (array $x, int $userid): ?string {
        global $db;
        $w = nation_war_held(true);
        return match (true) {
            $w === null || $w['id'] !== $x['id'] => 'That war is over.', $db->value('SELECT 1 FROM `v4_nation_war_signs` WHERE `war` = ? AND `userid` = ?', [$w['id'], $userid]) !== null => 'You have signed. They have it, and it is legible.', default => null,
        };
    },
    'do' => function (array $x, int $userid, int $now): string {
        global $db;
        $db->exec('INSERT IGNORE INTO `v4_nation_war_signs` (`war`, `userid`, `at`) VALUES (?, ?, ?)', [$x['id'], $userid, $now]);
        return 'You have signed. There is a pile of them, and somebody will put it in front of both Dons.';
    }]);

nation_say('peace_table', ['at' => 'war', 'name' => 'Offer a table for the talks', 'takes' => ['a' => 'city', 'id' => 'hidden'], 'who' => 'don', 'line' => 'For the Don of a city that is not in it. It is only a table: it makes a truce likelier, and it costs and earns you nothing.',
    'bar' => function (array $x, int $userid): ?string {
        $w = nation_war_held(true);
        return match (true) {
            $w === null || $w['id'] !== $x['id'] => 'That war is over.', $w['phase'] !== 'war' => 'It has not come to that yet.', in_array($x['a'], [$w['a'], $w['b']], true) => 'It wants a table that neither of them owns.',
            !empty($w['st']['host']) => city_name((int)$w['st']['host']) . ' has offered one already, and one is enough.', default => null,
        };
    },
    'do' => function (array $x, int $userid, int $now): string {
        $w = nation_war_held(true);
        $w['st']['host'] = $x['a'];
        nation_war_keep($w);
        nation_log('war', nation_line('war_host', (string)$w['id'], ['city' => city_name($x['a'])] + nation_war_names($w)), $x['a'], 0, 2);
        return 'They have both had a note about it. Whether they come is up to them.';
    }]);
