<?php
declare(strict_types=1);

/**
 * LMCodes: what a big gang of residents wants for the next one to four weeks, and how it goes about it. One row in v4_uw_plans for each (`slot` is the gang's number while it is on), one stage after another:
 *
 *   city      to be first in a city             look, a friend, money, lean on whoever is first now, a war if that was not enough, and keep it
 *   trade     one kind of company to itself     look, money, call on those who pay nobody, lean on those who pay somebody else, and keep it
 *   revenge   to be even with one gang          look, a friend, money, hurt them, a war, and let it be known
 *   name      to be spoken of                   look, money, a job people talk about, a kindness people talk about, and still be spoken of after that
 *   chair     to be the one the others ask      the house in order, a friend, money, somebody else's rent, a table, and still have the friends after it
 *
 * WHERE A STAGE STANDS IS READ, NOT REMEMBERED. Who is first in a city is the influence in v3_turf and the envelopes in v4_big_covers. Who has a trade is the envelopes. A friend is a treaty that is on. A war is a row in
 * v4_wars, a job one in v4_big_jobs. What is written down here is only what cannot be read anywhere: when a stage may be over (`from` in st), what they have done to whom, and why they changed their mind.
 *
 * WHEN A STAGE FAILS they go on without it, try again, take another city or trade or somebody else, want something else, or let it go: by temper, and for a reason that is kept in `hist`.
 *
 * NOBODY WHO PLAYS. Every step that costs somebody something asks uw_free() before, and again when the gangs are locked. A gang that is not free itself goes on wanting: it gathers influence at home, as it does without
 * a plan, and everything else waits until it is free, or it lets go. Companies are residents' (`npc` = 1) without a player at a post, as a string's are (string_firm_free()).
 *
 * MONEY. None is made. Dues come out of members' pockets, a friend's help out of the friend's kitty, arms and a kindness go into the till of a company of residents, and somebody else's rent into their kitty.
 * ARMS help with leaning on people. What a war goes by does not know of them.
 *
 * WHAT IS TOLD. Who has a plan, for what and against whom is in kind 'plan', which uw_note() never tells. The city hears what everybody can see: a kindness, a rent that is paid, and how it ended.
 *
 * In `st`: from, seen, hist [[at, line], ...], arg [respect, members] when it began, goal, last (try), miss, got (shops taken), hurt (what whoever wronged them has had back), war, job, friend, ear, hats, held, nowar, spoils, said (which words have been used).
 */
const MCC_UW_AIMS = [
    'city' => ['look', 'friend', 'money', 'lean', 'war', 'hold'],
    'trade' => ['look', 'money', 'call', 'lean', 'hold'],
    'revenge' => ['look', 'friend', 'money', 'lean', 'war', 'hold'],
    'name' => ['look', 'money', 'job', 'gift', 'hold'],
    'chair' => ['look', 'friend', 'money', 'help', 'table', 'hold'],
];
const MCC_UW_AIM_HOURS = ['look' => [12, 48], 'friend' => [8, 72], 'money' => [18, 120], 'call' => [18, 96], 'lean' => [24, 120], 'war' => [0, 96], 'job' => [6, 96], 'gift' => [12, 72], 'help' => [12, 96], 'table' => [12, 96], 'hold' => [60, 132]];       // not before, and not after
const MCC_UW_AIM_LONG = 30 * 86400;        // nobody wants anything for longer than this
const MCC_UW_AIM_REST = [30, 96];          // hours from the end of one to the beginning of the next
const MCC_UW_AIM_PATIENCE = ['proud' => 3, 'cold' => 3, 'sly' => 3, 'hot' => 2, 'kind' => 1, 'nervy' => 1];        // how often they change their mind before they let go
const MCC_UW_AIM_NERVE = ['hot' => 5, 'proud' => 3, 'cold' => 4, 'sly' => 6, 'kind' => -6, 'nervy' => -8];         // what temper is worth when they lean on somebody
const MCC_UW_AIM_TRY = 5 * 3600;           // from one try to the next
const MCC_UW_AIM_COVER = 8;                // an envelope counts for as much as this much influence, when it is asked who is first in a city
const MCC_UW_ARMS_DAYS = 14;               // how long what they have bought is any good
const MCC_UW_ARMS_PRICE = 30;              // a day of rent buys so many of a hundred
const MCC_UW_ARMS_FROM = ['garage', 'trucks', 'ships', 'mine'];      // who has a back gate wide enough
const MCC_UW_AIM_KEEP = 3;                 // days of rent they do not touch
const MCC_UW_AIM_HURT = 45 * 86400;        // how long a wrong is remembered

/* ---- the plan, as a row ---- */

function uw_plan_row(?array $r): ?array
{
    if ($r === null) {
        return null;
    }
    foreach (['id', 'slot', 'gang', 'city', 'target', 'stage', 'score', 'tries', 'began', 'due', 'ended'] as $k) {
        $r[$k] = (int)$r[$k];
    }
    $r['st'] = uw_unpack((string)$r['st']) + ['from' => 0, 'seen' => 0, 'hist' => []];
    return $r;
}

/** What a gang wants now, or null. */
function uw_plan(int $gang): ?array
{
    global $db;
    return uw_plan_row($db->row('SELECT * FROM `v4_uw_plans` WHERE `slot` = ?', [$gang]));
}

/** What everybody wants, by gang. */
function uw_plans(): array
{
    global $db;
    return array_column(array_map(uw_plan_row(...), $db->all('SELECT * FROM `v4_uw_plans` WHERE `slot` IS NOT NULL ORDER BY `slot`')), null, 'gang');
}

/** Write it down, unless it is over by now. Inside whatever transaction it belongs to. Its score is not touched: that is uw_plan_push(). */
function uw_plan_keep(array $p): bool
{
    global $db;
    return $db->transaction(function () use ($db, $p): bool {
        if ($db->value('SELECT 1 FROM `v4_uw_plans` WHERE `id` = ? AND `slot` = ? FOR UPDATE', [$p['id'], $p['gang']]) === null) {
            return false;
        }
        $p['st']['hist'] = array_slice($p['st']['hist'], -40);
        $db->exec('UPDATE `v4_uw_plans` SET `aim` = ?, `city` = ?, `target` = ?, `trade` = ?, `stage` = ?, `tries` = ?, `began` = ?, `due` = ?, `why` = ?, `st` = ? WHERE `id` = ?',
            [$p['aim'], $p['city'], $p['target'], $p['trade'], $p['stage'], min(200, $p['tries']), $p['began'], $p['due'], substr($p['why'], 0, 250), uw_pack($p['st']), $p['id']]);
        return true;
    });
}

/** The stage a plan is at. */
function uw_aim_stage(array $p): string
{
    return MCC_UW_AIMS[$p['aim']][$p['stage']] ?? 'hold';
}

/** The words a line about a plan may use. */
function uw_aim_names(array $p, array $with = []): array
{
    return $with + ['gang' => uw_name($p['gang']), 'other' => $p['target'] > 0 ? uw_name($p['target']) : 'nobody in particular', 'city' => $p['city'] > 0 ? city_name($p['city']) : 'the city', 'trade' => $p['trade'] !== '' ? uw_line('aims', "kinds_{$p['trade']}", '') : 'shops'];
}

/** One line of what they did or thought, kept with the plan and in the owner's book. The plan is to be kept after it. */
function uw_aim_say(array &$p, string $key, int $now, array $with = [], array $more = []): string
{
    $said = $p['st']['said'] ?? [];
    $seed = "{$p['id']}/{$key}/";
    for ($i = 0; $i < 8 && in_array($raw = crc32(uw_line('aims', $key, $seed . $i)), $said, true); $i++) {                // not in the same words twice, while there are others
    }
    $p['st']['said'] = array_slice([...$said, $raw], -40);
    $line = uw_line('aims', $key, $seed . min($i, 7), uw_aim_names($p, $with));
    $p['st']['hist'][] = [$now, $line];
    uw_note('plan', uw_name($p['gang']) . ': ' . $line, $more + ['gang' => $p['gang'], 'other' => $p['target'], 'city' => $p['city']]);
    return $line;
}

/** One of the lines for the city, and not one it has read lately: of those there are, the first by $seed that is not among the last things it was told. */
function uw_aim_told(string $key, string $seed, array $names): string
{
    global $db;
    $read = implode("\n", array_column($db->all('SELECT `line` FROM `v4_uw_log` WHERE `open` > 0 ORDER BY `id` DESC LIMIT 40'), 'line'));
    for ($i = 0; $i < 12; $i++) {
        $bits = preg_split('/\{\w+\}/', uw_line('aims', $key, "{$seed}/{$i}"));
        usort($bits, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        if (!str_contains($read, $bits[0])) {
            break;
        }
    }
    return uw_line('aims', $key, "{$seed}/{$i}", $names);
}

/** Change what the gang's own mark says of its plans: 'rest' (nothing new before), 'last' (aim), 'hurt' [gang, why, at]. */
function uw_aim_mark(int $gang, array $to): void
{
    global $db;
    $db->transaction(function () use ($db, $gang, $to): void {
        $st = $db->value('SELECT `st` FROM `v4_uw_gangs` WHERE `gang` = ? FOR UPDATE', [$gang]);
        $st !== null && uw_gang_mark($gang, 'aim', $to + (uw_unpack((string)$st)['aim'] ?? []));
    });
}

/** Something and the plan it belongs to, together or not at all: null when it was not to be. */
function uw_aim_both(callable $do): mixed
{
    global $db;
    try {
        return $db->transaction($do);
    } catch (DomainException) {                                                      // string_no(): somebody was quicker
        return null;
    }
}

/** Whether something that goes well so often in a hundred goes well now. A test may say what is thrown: $GLOBALS['mcc_uw_dice'], 1 to 100. */
function uw_aim_dice(int $odds): bool
{
    return ($GLOBALS['mcc_uw_dice'] ?? random_int(1, 100)) <= $odds;
}

/* ---- how things stand ---- */

/** The influence and the envelopes of each city, or of one: city => ['turf' => [gang => n], 'covers' => [gang => n], 'players' => the most a players' gang has there]. Last week counts for less as this one goes on, and a gang that is no more for nothing. Two queries. */
function uw_aim_towns(int $city = 0): array
{
    global $db;
    $out = $theirs = [];
    $none = ['turf' => [], 'covers' => [], 'players' => 0];
    [$week, $last, $left] = [turf_week(), turf_week(time() - 7 * 86400), turf_week_left() / (7 * 86400)];
    foreach ($db->all('SELECT `t`.`city`, `t`.`gang`, `t`.`week`, `t`.`points`, `x`.`gang` IS NULL AS `players` FROM `v3_turf` AS `t` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `t`.`gang` LEFT JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `t`.`gang` WHERE `t`.`week` IN (?, ?)' . ($city > 0 ? ' AND `t`.`city` = ' . $city : ''), [$week, $last]) as $r) {
        [$c, $g] = [(int)$r['city'], (int)$r['gang']];
        $out[$c] ??= $none;
        $n = (int)round((int)$r['points'] * ($r['week'] === $week ? 1 : $left));
        if ((int)$r['players'] === 1) {
            $theirs[$c][$g] = ($theirs[$c][$g] ?? 0) + $n;
            $out[$c]['players'] = max($out[$c]['players'], $theirs[$c][$g]);
        } else {
            $out[$c]['turf'][$g] = ($out[$c]['turf'][$g] ?? 0) + $n;
        }
    }
    foreach ($db->all('SELECT `city`, `gang`, COUNT(*) AS `n` FROM `v4_big_covers`' . ($city > 0 ? " WHERE `city` = {$city}" : '') . ' GROUP BY `city`, `gang`') as $r) {
        $out[(int)$r['city']] ??= $none;
        $out[(int)$r['city']]['covers'][(int)$r['gang']] = (int)$r['n'];
    }
    return $city > 0 ? [$city => $out[$city] ?? $none] : $out;
}

/** Who counts for what in one of those: gang => influence and envelopes together, the first first. */
function uw_aim_order(array $town): array
{
    $all = $town['turf'];
    foreach ($town['covers'] as $g => $n) {
        $all[$g] = ($all[$g] ?? 0) + MCC_UW_AIM_COVER * $n;
    }
    $all = array_filter($all);
    uksort($all, fn (int $a, int $b): int => [$all[$b], $a] <=> [$all[$a], $b]);
    return $all;
}

/** Whether a players' gang is first there. Nobody of theirs plans against that. */
function uw_aim_players(array $town): bool
{
    return $town['players'] >= MCC_TURF_MIN_POINTS && $town['players'] > max([0, ...$town['turf']]);
}

/** Who has the envelopes of one kind of company: ['n' => how many companies of theirs there are, 'by' => [gang => n], the most first]. */
function uw_aim_trade(string $kind): array
{
    global $db;
    $by = [];
    $n = 0;
    foreach ($db->all("SELECT `c`.`gang`, COUNT(*) AS `n` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id` WHERE `f`.`kind` = ? AND `f`.`state` = 'open' AND `f`.`npc` = 1 GROUP BY `c`.`gang` ORDER BY `n` DESC, `c`.`gang`", [$kind]) as $r) {
        $n += (int)$r['n'];
        $r['gang'] !== null && $by[(int)$r['gang']] = (int)$r['n'];
    }
    return ['n' => $n, 'by' => $by];
}

/** How many companies pay a gang, everywhere. */
function uw_aim_round(int $gang): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_big_covers` WHERE `gang` = ?', [$gang], 0);
}

/** The gangs of residents this one has a treaty with, and those the table calls its friends. */
function uw_aim_friends(int $gang): array
{
    global $db;
    $all = array_map('intval', array_column($db->all("SELECT `x`.`gang` FROM `v4_pacts` AS `p` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = IF(`p`.`a` = ?, `p`.`b`, `p`.`a`) WHERE `p`.`state` = 'on' AND (`p`.`a` = ? OR `p`.`b` = ?) ORDER BY `x`.`gang`", [$gang, $gang, $gang]), 'gang'));
    foreach (function_exists('uw_ties') ? uw_ties() : [] as $t) {
        if ($t['kind'] === 'friend' && in_array($gang, [(int)$t['a'], (int)$t['b']], true)) {
            $all[] = (int)$t['a'] === $gang ? (int)$t['b'] : (int)$t['a'];
        }
    }
    return array_values(array_unique($all));
}

/** The gang that wronged them, if there is one that may be paid back: [gang, how], or null. What they were told of first, then what their president remembers (`foe`). */
function uw_aim_wrong(array $g, int $now): ?array
{
    global $db;
    $all = [];
    [$who, $how, $at] = ($g['st']['aim']['hurt'] ?? null) ?: [0, '', 0];
    if ($who > 0 && $at > $now - MCC_UW_AIM_HURT) {
        $all[] = [(int)$who, (string)$how];
    }
    if ($g['foe'] > 0) {
        $how = (string)$db->value('SELECT `foe_why` FROM `v4_resident_gangs` WHERE `gang` = ?', [$g['gang']], '');
        $all[] = [$g['foe'], ['split' => 'split', 'gate' => 'gate', 'grudge' => 'words', 'words' => 'words'][$how] ?? 'lost'];
    }
    foreach ($all as [$who, $how]) {
        if ($who !== $g['gang'] && uw_free([$who]) === null && !in_array(great_gangs($g['gang'])[$who] ?? '', ['own', 'kin'], true)) {
            return [$who, $how];
        }
    }
    return null;
}

/* ---- making up their minds ---- */

/**
 * What it takes for this gang to want this: [['city', 'target', 'trade'], what goes in st, the reason's words], or a sentence saying why it cannot be. What $at leaves out is found.
 */
function uw_aim_pick(array $g, string $aim, array $at, int $now): array|string
{
    $us = $g['gang'];
    [$city, $target, $trade] = [(int)($at['city'] ?? 0), (int)($at['target'] ?? 0), (string)($at['trade'] ?? '')];
    if ($target === $us) {
        return 'They cannot want that of themselves.';
    }
    if ($target > 0 && ($no = uw_free([$target])) !== null) {
        return $no;
    }
    if ($aim === 'city') {
        if (big_shut()) {
            return 'Big money is shut at the switchboard, and a city is mostly who pays whom.';
        }
        if ($city > 0 && !isset(city_names()[$city])) {
            return 'There is no such city.';
        }
        $towns = uw_aim_towns($city);
        $firms = big_towns();
        $fit = function (int $c) use ($towns, $firms, $us, $g): ?string {
            $t = $towns[$c] ?? ['turf' => [], 'covers' => [], 'players' => 0];
            return match (true) {
                uw_aim_players($t) => 'Players have that city. It is not for them to want.',
                array_key_first(uw_aim_order($t)) === $us => 'They are first there as it is.',
                $c !== $g['city'] && ($firms[$c] ?? 0) < 2 => 'There is nothing there to be had.',
                default => null,
            };
        };
        if ($city === 0) {
            $city = $fit($g['city']) === null ? $g['city'] : 0;                                    // home first
            $might = $city > 0 ? [] : array_filter(array_keys($firms), fn (int $c): bool => $c !== $g['city'] && $fit($c) === null);
            if ($might) {                                                                          // then where they are known already, and there is more to be had
                usort($might, fn (int $a, int $b): int => [4 * ($towns[$b]['covers'][$us] ?? 0) + $firms[$b], $a] <=> [4 * ($towns[$a]['covers'][$us] ?? 0) + $firms[$a], $b]);
                $city = $might[random_int(0, min(2, count($might) - 1))];
            }
            if ($city === 0) {
                return 'There is no city left for them to want.';
            }
        }
        if (($no = $fit($city)) !== null) {
            return $no;
        }
        $order = uw_aim_order($towns[$city] ?? ['turf' => [], 'covers' => []]);
        $target = $target ?: (int)(array_key_first($order) ?? 0);
        return [['city' => $city, 'target' => $target, 'trade' => ''], empty($at['target']) ? [] : ['set' => 1], 'why_city' . ($target > 0 ? '' : '_open')];
    }
    if ($aim === 'trade') {
        if (big_shut()) {
            return 'Big money is shut at the switchboard, and that is all about envelopes.';
        }
        $free = big_round($g['members']) - uw_aim_round($us);
        if ($trade === '') {
            $trade = uw_aim_kind($us, (string)($at['not'] ?? ''));
        }
        if (!isset(MCC_FIRMS[$trade])) {
            return 'There is no trade like that for them to want.';
        }
        $t = uw_aim_trade($trade);
        $has = $t['by'][$us] ?? 0;
        $goal = min($t['n'], max(2, intdiv($t['n'] + 1, 2)), $has + 5, $has + $free);
        if ($t['n'] < 3) {
            return 'There are not enough of those to be worth a plan.';
        }
        if ($goal <= $has) {
            return $free < 1 ? 'They have as many doors to knock on as they can manage.' : 'They have that trade as it is.';
        }
        unset($t['by'][$us]);
        return [['city' => 0, 'target' => $target ?: (int)(array_key_first($t['by']) ?? 0), 'trade' => $trade], ['goal' => $goal], 'why_trade'];
    }
    if ($aim === 'revenge') {
        $how = 'word';
        if ($target === 0) {
            $wrong = uw_aim_wrong($g, $now);
            if ($wrong === null) {
                return 'Nobody has wronged them that they could do anything about.';
            }
            [$target, $how] = $wrong;
        }
        return [['city' => 0, 'target' => $target, 'trade' => ''], [], "why_revenge_{$how}"];
    }
    if ($aim === 'name' && big_shut()) {
        return 'Big money is shut at the switchboard, and nobody is spoken of for staying in.';
    }
    return [['city' => $g['city'], 'target' => 0, 'trade' => ''], ['arg' => [$g['respect'], $g['members']]], "why_{$aim}"];
}

/** A kind of company worth having to oneself: where there are three at least, the more they have of it already the better, and luck. '' when there is none. One query. */
function uw_aim_kind(int $gang, string $not = ''): string
{
    global $db;
    $odds = [];
    foreach ($db->all("SELECT `f`.`kind`, COUNT(*) AS `n`, COALESCE(SUM(`c`.`gang` = ?), 0) AS `ours` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' GROUP BY `f`.`kind` ORDER BY `f`.`kind`", [$gang]) as $r) {
        if ((int)$r['n'] >= 3 && 2 * (int)$r['ours'] < (int)$r['n'] && $r['kind'] !== $not && isset(MCC_FIRMS[$r['kind']])) {
            $odds[$r['kind']] = 1 + 2 * (int)$r['ours'];
        }
    }
    return $odds ? uw_aim_draw($odds) : '';
}

/** One key out of key => how likely. */
function uw_aim_draw(array $odds): string
{
    $at = random_int(1, max(1, array_sum($odds)));
    foreach ($odds as $k => $n) {
        $at -= $n;
        if ($at <= 0) {
            break;
        }
    }
    return (string)$k;
}

/** What a gang like this would want, and how much: aim => weight. Out of who they are and what has happened to them. */
function uw_aim_wishes(array $g): array
{
    $t = $g['temper'];
    $hurt = $g['foe'] > 0 || !empty($g['st']['aim']['hurt']);
    $odds = [
        'city' => 30 + ($g['form'] > 0 ? 10 : 0) + ($t === 'proud' ? 15 : 0),
        'trade' => 28 + (in_array($t, ['cold', 'sly'], true) ? 15 : 0),
        'revenge' => $hurt ? 25 + 5 * min(4, max(0, -$g['form'])) + (['hot' => 30, 'proud' => 20, 'cold' => 10][$t] ?? 0) : 0,
        'name' => 20 + ($g['form'] < 0 ? 12 : 0) + ($g['respect'] < MCC_GANG_START_RESPECT ? 12 : 0) + ($t === 'kind' ? 15 : 0),
        'chair' => $g['grip'] >= 55 && $g['members'] >= 12 ? 12 + (in_array($t, ['kind', 'sly'], true) ? 15 : 0) : 0,
    ];
    $last = (string)($g['st']['aim']['last'] ?? '');
    isset($odds[$last]) && $odds[$last] = intdiv($odds[$last], 4);                   // not the same thing again, if there is another
    return array_filter($odds);
}

/** A gang with nothing it wants makes up its mind. Whether it did. */
function uw_aim_choose(array $g, int $now): bool
{
    $odds = uw_aim_wishes($g);
    for ($i = 0; $odds && $i < 3; $i++) {
        $aim = uw_aim_draw($odds);
        if (uw_plan_start($g['gang'], $aim, [], $now) === null) {
            return true;
        }
        unset($odds[$aim]);
    }
    uw_aim_mark($g['gang'], ['rest' => $now + 86400]);                               // nothing worth wanting today
    return false;
}

/** Begin one. $at: 'city', 'target' (a gang), 'trade' (a key of MCC_FIRMS); what is left out is found. Null when it has begun, or why not. */
function uw_plan_start(int $gang, string $aim, array $at, int $now, string $why = ''): ?string
{
    global $db;
    if (!isset(MCC_UW_AIMS[$aim])) {
        return 'Nobody wants that.';
    }
    $g = uw_gang($gang);
    if ($g === null || $g['boss'] === 0) {
        return 'That is not a gang that makes plans.';
    }
    if (uw_plan($gang) !== null) {
        return 'They want something already.';
    }
    $got = uw_aim_pick($g, $aim, $at, $now);
    if (is_string($got)) {
        return $got;
    }
    [$on, $st, $reason] = $got;
    $did = $db->transaction(function () use ($db, $gang, $aim, $on, $st, $reason, $now, $why): bool {
        if ($db->exec('INSERT IGNORE INTO `v4_uw_plans` (`slot`, `gang`, `aim`, `city`, `target`, `trade`, `score`, `began`, `due`, `st`) VALUES (?, ?, ?, ?, ?, ?, 50, ?, ?, ?)', [$gang, $gang, $aim, $on['city'], $on['target'], $on['trade'], $now, $now, '{}']) !== 1) {
            return false;
        }
        $p = uw_plan($gang);
        $p['st'] = $st + $p['st'];
        uw_aim_enter($p, 0, $now);
        $p['why'] = $why !== '' ? $why : uw_line('aims', $reason, (string)$p['id'], uw_aim_names($p));
        $p['st']['hist'][] = [$now, $p['why']];
        uw_note('plan', ucfirst(uw_aim_want($p)), ['gang' => $gang, 'other' => $p['target'], 'city' => $p['city']]);
        return uw_plan_keep($p);
    });
    return $did ? null : 'They want something already.';
}

/** On to a stage: not over before `from`, and not after `due`. */
function uw_aim_enter(array &$p, int $stage, int $now): void
{
    $p['stage'] = $stage;
    [$least, $most] = MCC_UW_AIM_HOURS[uw_aim_stage($p)];
    $luck = crc32("aim/{$p['id']}/{$p['aim']}/{$stage}/{$p['tries']}") % 100;
    $p['st']['from'] = $now + (int)($least * 3600 * (1 + $luck / 200));
    $p['due'] = $now + $most * 3600;
    $p['st']['seen'] = $now;
    unset($p['st']['last'], $p['st']['miss'], $p['st']['held'], $p['st']['no'], $p['st']['hats'], $p['st']['offs']);
}

/* ---- the end of one ---- */

/** Whether a robbery that one of these plans set going must not go on: a player has come into one of the gangs since, or to work at $firm (0 for a vault). The plan may be over by now, or be about something else. Under the locks of big_job_end(). */
function uw_job_off(int $job, int $by, int $firm, array $gangs): bool
{
    global $db;
    foreach ($db->all('SELECT `st` FROM `v4_uw_plans` WHERE `gang` = ? AND (`ended` = 0 OR `ended` > ?)', [$by, time() - 30 * 86400]) as $p) {
        $st = uw_unpack((string)$p['st']);
        if (in_array($job, [(int)($st['job'] ?? 0), ...array_map(intval(...), $st['jobs'] ?? [])], true)) {
            return ($firm > 0 && !string_firm_free($firm, true)) || uw_free(array_values(array_unique(array_filter($gangs))), true) !== null;
        }
    }
    return false;
}

/** The live plan of a gang is over. $how: won, lost, left (they thought better of it), gone, or a word of the caller's. Whether there was one. Outside any transaction, for the others are told. */
function uw_plan_end(int $gang, string $how, string $why, int $now): bool
{
    global $db;
    $p = $db->transaction(function () use ($db, $gang, $how, $why, $now): ?array {
        $p = uw_plan_row($db->row('SELECT * FROM `v4_uw_plans` WHERE `slot` = ? FOR UPDATE', [$gang]));
        if ($p === null) {
            return null;
        }
        $p['st']['hist'][] = [$now, $why];
        $p = ['ended' => $now, 'how' => substr($how, 0, 10), 'why' => substr($why, 0, 250)] + $p;
        $db->exec('UPDATE `v4_uw_plans` SET `slot` = NULL, `ended` = ?, `how` = ?, `why` = ?, `st` = ? WHERE `id` = ?', [$now, $p['how'], $p['why'], uw_pack($p['st']), $p['id']]);
        $db->exec('DELETE FROM `v4_uw_plans` WHERE `ended` BETWEEN 1 AND ? LIMIT 50', [$now - 120 * 86400]);
        $how !== 'gone' && uw_note('plan', uw_name($gang) . ": {$why}", ['gang' => $gang, 'other' => $p['target'], 'city' => $p['city']]);
        return $p;
    });
    if ($p === null) {
        return false;
    }
    if ($how === 'gone') {
        return true;
    }
    [$least, $most] = MCC_UW_AIM_REST;
    uw_aim_mark($gang, ['rest' => $now + random_int($least, $most) * 3600, 'last' => $p['aim']] + ($p['aim'] === 'revenge' && $how !== 'left' ? ['hurt' => null] : []));        // it is settled, or they have had enough of it
    if (in_array($how, ['won', 'lost'], true)) {
        $boss = uw_gang($gang)['boss'] ?? 0;
        $boss > 0 && uw_sway($boss, $how === 'won' ? 12 : -6);
        // the city sees how it ended. Of one that came to nothing it hears only when they had got far enough for anybody to notice
        if ($how === 'won') {
            uw_note('aim', uw_aim_told("open_{$p['aim']}", "won/{$p['id']}", uw_aim_names($p)), ['open' => 2, 'gang' => $gang, 'city' => $p['city'], 'who' => $boss, 'other' => $p['aim'] === 'revenge' ? $p['target'] : 0]);
        } elseif ($p['stage'] >= 3) {
            uw_note('aim', uw_aim_told('open_lost', "lost/{$p['id']}", uw_aim_names($p)), ['open' => 1, 'gang' => $gang, 'who' => $boss]);
        }
        uw_happened("plan_{$how}", ['gang' => $gang, 'plan' => $p]);
    }
    return true;
}

/** Something has made it likelier, or less so. $why is kept with the plan. Whether there is one. */
function uw_plan_push(int $gang, int $by, string $why): bool
{
    global $db;
    return $db->transaction(function () use ($db, $gang, $by, $why): bool {
        $p = uw_plan_row($db->row('SELECT * FROM `v4_uw_plans` WHERE `slot` = ? FOR UPDATE', [$gang]));
        if ($p === null) {
            return false;
        }
        $db->exec('UPDATE `v4_uw_plans` SET `score` = GREATEST(0, LEAST(100, `score` + ?)) WHERE `id` = ?', [$by, $p['id']]);
        if ($why !== '') {
            $p['st']['hist'][] = [time(), $why];
            uw_plan_keep($p);
        }
        return true;
    });
}

/* ---- a turn ---- */

/** What a gang does about what it wants, when it thinks. Whether that was its turn. */
function uw_aim_turn(array $g, int $now): bool
{
    $p = uw_plan($g['gang']);
    if ($p === null) {
        if (!isset($g['st']['aim']['rest'])) {                                       // new to this: they do not all begin on the same day
            uw_aim_mark($g['gang'], ['rest' => $now + crc32("aim/first/{$g['gang']}") % (3 * 86400)]);
            return false;
        }
        return (int)$g['st']['aim']['rest'] <= $now && uw_aim_choose($g, $now);
    }
    $still = $now - $p['st']['seen'] - 12 * 3600;                                    // nobody lived through this, and neither did they
    if ($still > 0) {
        foreach (['due', 'began'] as $k) {
            $p[$k] += $still;
        }
        $p['st']['from'] += $still;
    }
    $p['st']['seen'] = $now;
    if ($p['score'] < 10 || $now - $p['began'] > MCC_UW_AIM_LONG) {
        return uw_plan_end($g['gang'], 'lost', uw_line('aims', $p['score'] < 10 ? 'end_heart' : 'end_long', (string)$p['id'], uw_aim_names($p)), $now);
    }
    $p['aim'] === 'city' && $p['city'] === $g['city'] && uw_aim_walk($g);
    $stage = uw_aim_stage($p);
    [$how, $key, $with] = ('uw_step_' . $stage)($p, $g, $now) + [1 => '', 2 => []];
    if ($how === 'wait' && $now >= $p['due']) {
        // out of time. While somebody has come in whom they cannot ask anything of, it is not their doing
        if (uw_free([$g['gang']]) !== null) {
            $p['st']['held'] = ($p['st']['held'] ?? 0) + 1;
            if ($p['st']['held'] > 3) {
                return uw_plan_end($g['gang'], 'left', uw_line('aims', 'end_held', (string)$p['id'], uw_aim_names($p)), $now);
            }
            $p['due'] = $now + 2 * 86400;
        } else {
            [$how, $key] = ['fail', $key ?: "late_{$stage}"];
        }
    }
    if ($how === 'wait') {
        uw_plan_keep($p);
        return false;
    }
    if ($how === 'did') {
        return uw_plan_keep($p);
    }
    if ($how === 'done') {
        $key !== '' && uw_aim_say($p, $key, $now, $with);
        return uw_aim_next($p, $g, $now);
    }
    return uw_aim_failed($p, $g, $stage, $key, $with, $now);
}

/** The next stage that is of any use, or it is done. */
function uw_aim_next(array $p, array $g, int $now): bool
{
    global $db;
    $all = MCC_UW_AIMS[$p['aim']];
    for ($i = $p['stage'] + 1; $i < count($all) && uw_aim_skips($p, $g, $all[$i], $now); $i++) {
    }
    $db->exec('UPDATE `v4_uw_plans` SET `score` = LEAST(100, `score` + 6) WHERE `id` = ?', [$p['id']]);
    if ($i < count($all)) {
        uw_aim_enter($p, $i, $now);
        return uw_plan_keep($p);
    }
    uw_plan_keep($p);
    return uw_plan_end($g['gang'], 'won', uw_line('aims', "won_{$p['aim']}", (string)$p['id'], uw_aim_names($p)), $now);
}

/** Whether they can do without a stage as things are. */
function uw_aim_skips(array &$p, array $g, string $stage, int $now): bool
{
    if ($stage === 'friend' && $p['aim'] !== 'chair' && in_array($g['temper'], ['proud', 'hot'], true)) {
        uw_aim_say($p, 'alone', $now);
        return true;
    }
    if ($p['aim'] === 'city' && in_array($stage, ['lean', 'war'], true)) {
        return array_key_first(uw_aim_order(uw_aim_towns($p['city'])[$p['city']])) === $g['gang'] || ($stage === 'war' && ($p['target'] === 0 || !empty($p['st']['nowar'])));
    }
    if ($p['aim'] === 'trade' && $stage === 'lean') {
        return (uw_aim_trade($p['trade'])['by'][$g['gang']] ?? 0) >= $p['st']['goal'];
    }
    return false;
}

/** A stage came to nothing. $key: which words. What they do now is by what it was, how often they have changed their mind, and temper. */
function uw_aim_failed(array $p, array $g, string $stage, string $key, array $with, int $now): bool
{
    $why = uw_aim_say($p, $key, $now, $with);
    uw_plan_push($g['gang'], in_array($stage, ['war', 'hold'], true) ? -12 : -6, '');
    $at = fn (string $s): int => (int)array_search($s, MCC_UW_AIMS[$p['aim']], true);
    if ($stage === 'call' || ($stage === 'friend' && $p['aim'] !== 'chair')) {       // then without
        return uw_aim_next($p, $g, $now);
    }
    if ($stage === 'lean' && in_array($p['aim'], ['city', 'revenge'], true) && $p['target'] > 0 && empty($p['st']['nowar']) && $key !== 'fail_target') {
        return uw_aim_next($p, $g, $now);                                            // asking did not help
    }
    if ($stage === 'war' && $p['aim'] === 'revenge' && $key !== 'fail_war_lost' && ($p['st']['hurt'] ?? 0) >= 3) {
        uw_aim_say($p, 'even', $now);
        return uw_aim_next($p, $g, $now);
    }
    if ($p['tries'] >= (MCC_UW_AIM_PATIENCE[$g['temper']] ?? 2)) {
        return uw_plan_end($g['gang'], 'lost', $why, $now);
    }
    $p['tries']++;
    // whoever lost a war over a city remembers who won it, and some want nothing else after that
    if ($key === 'fail_war_lost') {
        if ($p['aim'] === 'city' && in_array($g['temper'], ['hot', 'proud', 'cold'], true) && uw_free([$p['target']]) === null) {
            return uw_aim_turn_to($p, $g, 'revenge', ['target' => $p['target']], 'turn_revenge', $now);
        }
        return uw_plan_end($g['gang'], 'lost', $why, $now);
    }
    $again = function (string $s, string $say) use (&$p, $at, $now): bool {
        uw_aim_enter($p, $at($s), $now);
        uw_aim_say($p, $say, $now);
        return uw_plan_keep($p);
    };
    return match (true) {
        $stage === 'money' && $p['tries'] < 2 => $again('money', 'again_money'),
        $p['aim'] === 'city' && $stage === 'war' && $key !== 'fail_target' => $again('lean', 'again_lean'),
        $p['aim'] === 'city' && $stage === 'hold' && $p['tries'] < 3 => $again('lean', 'again_lean'),
        $p['aim'] === 'city' && $stage !== 'money' => uw_aim_turn_to($p, $g, 'city', [], 'turn_city', $now),
        $p['aim'] === 'trade' && in_array($stage, ['call', 'lean', 'look', 'hold'], true) => uw_aim_turn_to($p, $g, 'trade', ['not' => $p['trade']], 'turn_trade', $now),
        $p['aim'] === 'revenge' && $stage === 'war' && $key !== 'fail_target' => $again('lean', 'again_lean'),
        $p['aim'] === 'revenge' && $key === 'fail_target' => uw_aim_turn_to($p, $g, 'name', [], 'turn_name', $now),
        $p['aim'] === 'name' && in_array($stage, ['job', 'hold'], true) => $again('job', 'again_job'),
        $p['aim'] === 'chair' && in_array($stage, ['table', 'hold'], true) => $again('friend', 'again_friend'),
        $p['aim'] === 'chair' => uw_aim_turn_to($p, $g, 'name', [], 'turn_name', $now),
        default => uw_plan_end($g['gang'], 'lost', $why, $now),
    };
}

/** They want something else now, or somewhere else: the same plan with another heart in it. What they have bought and whom they know they keep. */
function uw_aim_turn_to(array $p, array $g, string $aim, array $at, string $say, int $now): bool
{
    $was = [$p['aim'], $p['city'], $p['trade']];
    $got = uw_aim_pick($g, $aim, $at, $now);
    if (is_string($got) || $was === [$aim, $got[0]['city'], $got[0]['trade']]) {
        return uw_plan_end($g['gang'], 'lost', end($p['st']['hist'])[1], $now);
    }
    $names = ['was' => $was[0] === 'trade' ? uw_line('aims', "kinds_{$was[2]}", '') : ($was[1] > 0 ? city_name($was[1]) : 'that')];
    [$on, $st] = $got;
    $p = ['aim' => $aim] + $on + $p;
    $p['st'] = $st + array_diff_key($p['st'], array_flip(['goal', 'got', 'hurt', 'war', 'war_won', 'job', 'vault', 'nowar', 'spoils', 'arg', 'set', 'ear', 'lent', 'hats', 'helped', 'table', 'asked']));
    $p['why'] = uw_aim_say($p, $say, $now, $names);
    uw_aim_enter($p, 0, $now);
    function_exists('uw_grip') && uw_grip($g['gang'], -1, 'They were told to want one thing, and then to want another');
    return uw_plan_keep($p);
}

/* ---- the stages: [how, words, names]. how: wait, did (something, and not done yet), done, fail ---- */

/** Whether a stage may be over yet. */
function uw_aim_ripe(array $p, int $now): bool
{
    return $now >= $p['st']['from'];
}

/** Whether it is time for another try, and then it is made. */
function uw_aim_tries(array &$p, int $now): bool
{
    if ($now < (int)($p['st']['last'] ?? 0) + MCC_UW_AIM_TRY) {
        return false;
    }
    $p['st']['last'] = $now;
    return true;
}

/** A gang of theirs takes a walk round its own city: the influence it may gather in a week anyway (resident_gang_turn()), and no more of it, sooner. */
function uw_aim_walk(array $g): void
{
    global $db;
    if ($g['week'] !== turf_week() || ($n = min(random_int(1, 3), resident_turf_most($g) - $g['turf'])) < 1) {
        return;
    }
    $db->transaction(function () use ($db, $g, $n): void {
        if ($db->exec('UPDATE `v4_resident_gangs` SET `turf` = `turf` + ? WHERE `gang` = ? AND `turf` = ? AND `week` = ?', [$n, $g['gang'], $g['turf'], $g['week']]) === 1) {
            turf_add($g['city'], $g['gang'], $n);
        }
    });
}

function uw_step_look(array &$p, array $g, int $now): array
{
    $us = $g['gang'];
    if (!uw_aim_ripe($p, $now)) {
        return ['wait'];
    }
    if ($p['target'] > 0 && uw_free([$p['target']]) !== null) {
        return ['fail', 'fail_target'];
    }
    if ($p['aim'] === 'city') {
        $town = uw_aim_towns($p['city'])[$p['city']];
        if (uw_aim_players($town)) {
            return ['fail', 'fail_look'];
        }
        $order = uw_aim_order($town);
        unset($order[$us]);
        $top = (int)(array_key_first($order) ?? 0);
        if (empty($p['st']['set']) && $top !== $p['target'] && ($top === 0 || uw_free([$top]) === null)) {      // it is somebody else by now
            $p['target'] = $top;
        }
    } elseif ($p['aim'] === 'trade' && uw_aim_trade($p['trade'])['n'] < 3) {
        return ['fail', 'fail_look'];
    } elseif ($p['aim'] === 'chair' && $g['grip'] < 45) {
        return ['wait', 'fail_grip'];
    }
    if ($p['target'] > 0 && in_array($p['aim'], ['city', 'revenge'], true)) {
        in_array(great_gangs($us)[$p['target']] ?? '', ['own', 'kin'], true) && $p['st']['nowar'] = 1;                // not on their own family
        if (function_exists('uw_ear_plant') && uw_free([$us, $p['target']]) === null && uw_ear_plant($p['target'], 'gang', $us, $now) === null) {
            $p['st']['ear'] = 1;
        }
    }
    return ['done', $p['aim'] === 'city' && $p['target'] === 0 ? 'done_look_open' : "done_look_{$p['aim']}"];
}

function uw_step_friend(array &$p, array $g, int $now): array
{
    global $db;
    $us = $g['gang'];
    if (!uw_aim_ripe($p, $now)) {
        return ['wait'];
    }
    $have = array_values(array_diff(uw_aim_friends($us), [$p['target']]));
    $need = $p['aim'] === 'chair' ? min(2, 1 + $p['tries']) : 1;
    if (count($have) >= $need) {
        $p['st']['friend'] = $have[crc32("aim/friend/{$p['id']}") % count($have)];
        return ['done', 'done_friend', ['friend' => uw_name($p['st']['friend'])]];
    }
    if (!uw_aim_tries($p, $now) || uw_free([$us]) !== null) {
        return ['wait'];
    }
    // whoever has no love for the same people, then whoever is about their size
    $all = array_filter(uw_gangs(true), fn (array $x): bool => !in_array($x['gang'], [$us, $p['target'], $g['foe'], ...$have], true) && $x['foe'] !== $us && $x['boss'] > 0);
    uasort($all, fn (array $a, array $b): int => [$b['foe'] > 0 && $b['foe'] === $p['target'], abs($a['members'] - $g['members']), $a['gang']] <=> [$a['foe'] > 0 && $a['foe'] === $p['target'], abs($b['members'] - $g['members']), $b['gang']]);
    $all = array_slice(array_values($all), 0, 6);
    if (!$all) {
        return ['wait'];
    }
    $x = $all[random_int(0, count($all) - 1)];
    if (!uw_aim_dice(55 + (in_array($g['temper'], ['kind', 'sly'], true) ? 15 : 0)) || uw_free([$us, $x['gang']]) !== null || gang_war_between($us, $x['gang'])) {
        return ['did'];
    }
    $no = function_exists('uw_befriend') ? uw_befriend($us, $x['gang'], 'They have been seen eating together', $now) : (pact_bar($us, $x['gang']) ?? (pact_resident_offer($us, $now, $x['gang']) === null ? 'They would not sign.' : null));
    if ($no !== null || $need > 1 + count($have)) {
        return ['did'];
    }
    $p['st']['friend'] = $x['gang'];
    return ['done', 'done_friend', ['friend' => $x['name']]];
}

/** What a stage of the plan is going to cost, in days of rent: arms for whoever has people to lean on, something to give for the others. */
function uw_aim_needs(array $p): int
{
    return ['city' => 2, 'trade' => 1, 'revenge' => 2, 'name' => 2, 'chair' => 2][$p['aim']];
}

function uw_step_money(array &$p, array $g, int $now): array
{
    $us = $g['gang'];
    if (uw_free([$us]) !== null) {
        return ['wait'];
    }
    $rent = max(1, resident_gang_rent($g['members'], $g['near']));
    $want = $rent * (MCC_UW_AIM_KEEP + uw_aim_needs($p));
    if ($g['kitty'] >= $want || ($now >= $p['due'] && $g['kitty'] >= $rent * (MCC_UW_AIM_KEEP + 0.5))) {
        if (!uw_aim_ripe($p, $now)) {
            return ['wait'];
        }
        if (!in_array($p['aim'], ['city', 'trade', 'revenge'], true) || $g['arms'] >= 40) {
            return ['done', 'done_money'];
        }
        $sum = min($rent * uw_aim_needs($p), $g['kitty'] - $rent * MCC_UW_AIM_KEEP);
        $shop = uw_aim_arms($p, $g, $sum, $rent, $now);
        return $shop === null ? ['done', 'done_money_only'] : ['done', 'done_money_arms', ['shop' => $shop, 'sum' => money_formatter($sum)]];
    }
    // a friend first, then the hat
    $friend = (int)($p['st']['friend'] ?? 0);
    if ($friend > 0 && empty($p['st']['lent'])) {
        $p['st']['lent'] = 1;
        $sum = uw_aim_lends($p, $us, $friend);
        if ($sum > 0) {
            uw_aim_say($p, 'did_lent', $now, ['friend' => uw_name($friend), 'sum' => money_formatter($sum)], ['money' => $sum]);
            return ['did'];
        }
    }
    if (($p['st']['hats'] ?? 0) < 6 && uw_aim_tries($p, $now)) {
        $p['st']['hats'] = ($p['st']['hats'] ?? 0) + 1;
        $sum = uw_aim_hat($us);
        if ($sum > 0 && $p['st']['hats'] === 1) {
            uw_aim_say($p, 'did_hat', $now, ['sum' => money_formatter($sum)], ['money' => $sum]);
        }
        return ['did'];
    }
    return ['wait'];
}

/** The hat goes round: up to four of them with money on them pay their dues once more. What came in. */
function uw_aim_hat(int $gang): int
{
    global $db;
    $ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `users` WHERE `gang` = ? AND `user_level` = 0 ORDER BY `money` DESC, `userid` LIMIT 8', [$gang]), 'userid'));
    $ids = array_slice(array_values(array_intersect($ids, array_keys(uw_unasked($ids)), array_diff($ids, array_keys(string_busy($ids))))), 0, 4);
    if (!$ids) {
        return 0;
    }
    return $db->transaction(function () use ($db, $gang, $ids): int {
        $all = $db->all('SELECT * FROM `users` WHERE `userid` IN (' . implode(', ', $ids) . ') AND `gang` = ? AND `user_level` = 0 ORDER BY `userid` FOR UPDATE', [$gang]);
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) FOR UPDATE', 'gangID', [$gang]);
        if (uw_free([$gang], true) !== null) {
            return 0;
        }
        $kitty = fn (): int => (int)$db->value('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ? FOR UPDATE', [$gang], 0);
        $was = $kitty();
        foreach ($all as $u) {
            resident_club_pay($u);
        }
        return $kitty() - $was;
    });
}

/** A friend who has plenty puts something in: a day of their own rent, out of one kitty and into the other. */
function uw_aim_lends(array $p, int $us, int $friend): int
{
    global $db;
    $x = uw_gang($friend);
    $rent = $x === null ? 0 : resident_gang_rent($x['members'], $x['near']);
    if ($x === null || $x['kitty'] < 8 * $rent || uw_free([$us, $friend]) !== null) {
        return 0;
    }
    return $db->transaction(function () use ($us, $friend, $rent): int {
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$us, $friend]);
        return uw_free([$us, $friend], true) === null && uw_kitty($friend, -$rent) && uw_kitty($us, $rent) ? $rent : 0;
    });
}

/** A company of residents, locked, without a player at a post or waiting for one. */
function uw_aim_firm(int $id): ?array
{
    $f = big_firm($id);
    return $f !== null && string_firm_free($id, true) ? $f : null;
}

/** Money out of the kitty and into the till of a company of theirs. In a transaction, the company locked. $f with the money in it. */
function uw_aim_pays(int $gang, array &$f, int $sum, string $note): bool
{
    gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) FOR UPDATE', 'gangID', [$gang]);
    if ($sum < 1 || uw_free([$gang], true) !== null || !uw_kitty($gang, -$sum)) {
        return false;
    }
    $f['till'] += $sum;
    firm_book($f['id'], ['other' => $sum]);
    firm_note($f['id'], [$note]);
    firm_save($f);
    return true;
}

/** They buy what they need, at the back gate of a company with a big one: the nearest to home. Its name, or null when nobody would sell. */
function uw_aim_arms(array $p, array $g, int $sum, int $rent, int $now): ?string
{
    global $db;
    $kinds = "'" . implode("', '", MCC_UW_ARMS_FROM) . "'";
    $firm = (int)$db->value("SELECT `id` FROM `v4_firms` WHERE `kind` IN ({$kinds}) AND `state` = 'open' AND `npc` = 1 ORDER BY `city` = ? DESC, `id` LIMIT 1", [$g['city']], 0);
    $points = (int)min(100 - $g['arms'], $sum * MCC_UW_ARMS_PRICE / $rent);
    if ($firm === 0 || $points < 5) {
        return null;
    }
    return $db->transaction(function () use ($g, $firm, $sum, $points, $now, $p): ?string {
        $f = uw_aim_firm($firm);
        if ($f === null || !uw_aim_pays($g['gang'], $f, $sum, uw_line('aims', 'diary_arms', "{$p['id']}/{$firm}"))) {
            return null;
        }
        uw_gang_set($g['gang'], ['arms' => $g['arms'] + $points, 'arms_until' => max($now, time()) + MCC_UW_ARMS_DAYS * 86400]);
        uw_note('arms', $g['name'] . ' bought ' . $points . ' in a hundred of what they need at the back gate of ' . big_name($f['name']) . '.', ['gang' => $g['gang'], 'city' => $f['city'], 'money' => $sum]);
        return big_name($f['name']);
    });
}

/* ---- calling on people, and leaning on them ---- */

/** How many in a hundred of their tries at this gang go well: arms, numbers, somebody inside, a friend, temper, and how it has gone so far. */
function uw_aim_odds(array $p, array $g, ?array $them): int
{
    $odds = 35 + intdiv($g['arms'], 5) + (empty($p['st']['ear']) ? 0 : 8) + (empty($p['st']['friend']) ? 0 : 5) + (MCC_UW_AIM_NERVE[$g['temper']] ?? 0) + intdiv($p['score'] - 50, 5);
    if ($them !== null) {
        $odds += (int)max(-14, min(14, 12 * log(max(1, $g['members'] * $g['near']) / max(1, $them['members'] * $them['near']))));
    }
    return max(15, min(85, $odds));
}

/** Companies this plan could do with, some of them: those who pay nobody ($free), or those who pay others. [['id', 'city', 'gang'], ...] */
function uw_aim_doors(array $p, bool $free): array
{
    global $db;
    [$sql, $with] = match ($p['aim']) {
        'city' => ['`f`.`city` = ?', [$p['city']]],
        'trade' => ['`f`.`kind` = ?', [$p['trade']]],
        default => ['`c`.`gang` = ?', [$p['target']]],
    };
    return $db->all('SELECT `f`.`id`, `f`.`city`, COALESCE(`c`.`gang`, 0) AS `gang` FROM ' . ($free ? '`v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id`' : '`v4_big_covers` AS `c` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `c`.`firm`')
        . " WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND {$sql} AND " . ($free ? '`c`.`firm` IS NULL ORDER BY `f`.`id` LIMIT 12' : '`c`.`gang` <> ? ORDER BY `c`.`gang` = ? DESC, `c`.`missed` DESC, `c`.`fear`, `c`.`firm` LIMIT 12'), $free ? $with : [...$with, $p['gang'], $p['target']]);
}

/**
 * One company pays them from now on, and whoever it paid until now does not. By big money's own door (big_cover_put()), with its own limit to a round, and only while it still pays $from. Its name, or null when it was not to be.
 * The plan is kept with it, in the one transaction: $p as it is after.
 */
function uw_aim_take(array &$p, array $g, int $firm, int $from): ?string
{
    global $db;
    $us = $g['gang'];
    $did = uw_aim_both(function () use ($db, $p, $us, $firm, $from): ?array {
        $c = $db->row('SELECT * FROM `v4_big_covers` WHERE `firm` = ? FOR UPDATE', [$firm]);
        $f = (int)($c['gang'] ?? 0) === $from ? uw_aim_firm($firm) : null;
        $all = $f === null ? [] : big_gangs(...array_filter([$us, $from]));
        if (!isset($all[$us]) || ($from > 0 && !isset($all[$from])) || uw_aim_round($us) >= big_round((int)$all[$us]['members']) || uw_free(array_keys($all), true) !== null) {
            return null;
        }
        $shop = big_name($f['name']);
        $them = big_name($all[$us]['gangNAME']);
        big_cover_put($f, $all[$us], (int)($c['rate'] ?? MCC_BIG_RATE[0] + 1), $from > 0 ? 55 : MCC_BIG_FEAR);
        big_flow($f['city'], $from > 0 ? 'moved' : 'call', ['gang', $us, $them], ['firm', $firm, $shop], 0, $from > 0 ? 55 : 40, uw_line('aims', $from > 0 ? 'flow_moved' : 'flow_call', "{$p['id']}/{$firm}", ['gang' => $them, 'shop' => $shop]));
        firm_note($firm, [uw_line('aims', $from > 0 ? 'diary_moved' : 'diary_call', "{$p['id']}/{$firm}")]);
        $p['st']['got'] = ($p['st']['got'] ?? 0) + 1;
        $from > 0 && $from === $p['target'] && $p['st']['hurt'] = ($p['st']['hurt'] ?? 0) + 1;
        return uw_plan_keep($p) ? [$p, $shop] : string_no('');
    });
    if ($did === null) {
        return null;
    }
    [$p, $shop] = $did;
    $from > 0 && function_exists('uw_trust') && uw_trust($us, $from, -8, "{$shop} pays " . $g['name'] . ' now, and did not before');
    return $shop;
}

/** One try at one door, by a gang that may (and against a target that may be). Words and names of what came of it, or null when there was nobody to try. */
function uw_aim_try(array &$p, array $g, bool $free): ?array
{
    $doors = uw_aim_doors($p, $free);
    shuffle($doors);
    usort($doors, fn (array $a, array $b): int => ((int)$b['gang'] === $p['target']) <=> ((int)$a['gang'] === $p['target']));
    foreach (array_slice($doors, 0, 4) as $d) {
        [$firm, $from] = [(int)$d['id'], (int)$d['gang']];
        if (big_cracked((int)$d['city']) || !string_firm_free($firm)) {
            continue;                                                                // a policeman in the doorway, or a player behind the counter
        }
        if ($from > 0 && ($from !== $p['target'] || $p['aim'] === 'trade') && uw_free([$from]) !== null) {
            continue;
        }
        if (!uw_aim_dice($free ? 75 : uw_aim_odds($p, $g, $from > 0 ? uw_aim_size($from) : null))) {
            $p['st']['miss'] = ($p['st']['miss'] ?? 0) + 1;
            return ['', []];
        }
        $shop = uw_aim_take($p, $g, $firm, $from);
        return $shop === null ? null : [$from > 0 ? 'did_moved' : 'did_call', ['shop' => $shop] + ($from > 0 ? ['other' => uw_name($from)] : [])];
    }
    return null;
}

/** How big a gang is, for the odds. */
function uw_aim_size(int $gang): ?array
{
    global $db;
    return $db->row('SELECT `members`, `near` FROM `v4_resident_gangs` WHERE `gang` = ?', [$gang]);
}

/** Those who pay nobody. */
function uw_step_call(array &$p, array $g, int $now): array
{
    $t = uw_aim_trade($p['trade']);
    if (($t['by'][$g['gang']] ?? 0) >= $p['st']['goal']) {
        return uw_aim_ripe($p, $now) ? ['done', 'done_call', ['n' => $t['by'][$g['gang']]]] : ['wait'];
    }
    if ($t['n'] === array_sum($t['by'])) {                                           // everybody pays somebody
        return uw_aim_ripe($p, $now) ? ['done', 'done_call_none'] : ['wait'];
    }
    if (big_shut() || !uw_aim_tries($p, $now) || uw_free([$g['gang']]) !== null) {
        return ['wait'];
    }
    $did = uw_aim_try($p, $g, true);
    if ($did !== null && $did[0] !== '') {
        uw_aim_say($p, $did[0], $now, $did[1]);
        return ['did'];
    }
    return $did === null && uw_aim_ripe($p, $now) ? ['done', 'done_call_none'] : ['did'];
}

/** Those who pay others, or the people they pay. */
function uw_step_lean(array &$p, array $g, int $now): array
{
    $us = $g['gang'];
    $got = (int)($p['st']['got'] ?? 0);
    if ($p['aim'] === 'city') {
        $town = uw_aim_towns($p['city'])[$p['city']];
        if (uw_aim_players($town)) {
            return ['fail', 'fail_look'];
        }
        $enough = array_key_first(uw_aim_order($town)) === $us;
    } else {
        $enough = $p['aim'] === 'trade' ? (uw_aim_trade($p['trade'])['by'][$us] ?? 0) >= $p['st']['goal'] : ($p['st']['hurt'] ?? 0) >= ($p['tries'] > 0 && empty($p['st']['vault']) ? 3 : 2);       // two shops, and the second time their vault as well
    }
    if ($enough) {
        if (!uw_aim_ripe($p, $now)) {
            return ['wait'];
        }
        // the city sees shops change hands. It does not hear whose idea it was
        $got > 1 && $p['aim'] !== 'revenge' && uw_note('lean', uw_aim_told($p['aim'] === 'city' ? 'open_lean' : 'open_lean_trade', "lean/{$p['id']}/{$p['tries']}", uw_aim_names($p, ['n' => $got])), ['open' => 1, 'city' => $p['city']]);
        return ['done', 'done_lean', ['n' => $got]];
    }
    if (($p['st']['miss'] ?? 0) >= 3) {
        return uw_aim_ripe($p, $now) ? ['fail', 'fail_lean'] : ['wait'];
    }
    if (big_shut() || !uw_aim_tries($p, $now)) {
        return ['wait', 'fail_lean'];
    }
    $both = $p['target'] > 0 && $p['aim'] !== 'trade' ? [$us, $p['target']] : [$us];
    if (uw_free($both) !== null) {
        return uw_free([$us]) !== null ? ['wait', 'fail_lean'] : ['fail', 'fail_target'];
    }
    // a job on their vault, for whoever is after them and nothing else
    if ($p['aim'] === 'revenge' && (!empty($p['st']['job']) || ($p['tries'] > 0 && empty($p['st']['vault'])))) {
        return uw_aim_vault($p, $g, $now);
    }
    if ($p['aim'] === 'city' && $p['target'] > 0 && random_int(1, 3) === 1 && uw_aim_quiet($p, $g)) {
        return ['did'];
    }
    $did = ($p['aim'] === 'revenge' ? null : uw_aim_try($p, $g, true)) ?? uw_aim_try($p, $g, false);
    if ($did === null) {
        if ($p['aim'] === 'city' && $p['target'] > 0 && uw_aim_quiet($p, $g)) {
            return ['did'];
        }
        return uw_aim_ripe($p, $now) ? ['fail', 'fail_lean_none'] : ['wait'];
    }
    if ($did[0] === '') {
        ($p['st']['miss'] ?? 0) === 2 && uw_aim_say($p, 'did_miss', $now);
        return ['did'];
    }
    uw_aim_say($p, $did[0], $now, $did[1]);
    return ['did'];
}

/** Whoever is first in the city shows less of themselves there: some of this week's influence is gone. It goes to nobody. Whether there was any. Whoever calls has asked uw_free() of both. */
function uw_aim_quiet(array $p, array $g): bool
{
    global $db;
    if (!uw_aim_dice(uw_aim_odds($p, $g, uw_aim_size($p['target'])))) {
        return false;
    }
    return $db->transaction(function () use ($db, $p, $g): bool {
        gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$g['gang'], $p['target']]);
        return uw_free([$g['gang'], $p['target']], true) === null && $db->exec('UPDATE `v3_turf` SET `points` = GREATEST(0, `points` - ?) WHERE `city` = ? AND `gang` = ? AND `week` = ? AND `points` > 0', [random_int(3, 6), $p['city'], $p['target'], turf_week()]) === 1;
    });
}

/** The vault of whoever wronged them, by the ordinary way of doing that (BigMoneyJobs.php). */
function uw_aim_vault(array &$p, array $g, int $now): array
{
    global $db;
    $them = $p['target'];
    if (!empty($p['st']['job'])) {
        $state = (string)$db->value('SELECT `state` FROM `v4_big_jobs` WHERE `id` = ?', [$p['st']['job']], 'off');
        if ($state === 'plan') {
            return ['wait'];
        }
        $p['st']['vault'] = $state;
        unset($p['st']['job']);
        if ($state === 'won') {
            $p['st']['hurt'] = ($p['st']['hurt'] ?? 0) + 3;
            return ['done', 'done_vault'];
        }
        return $state === 'lost' ? ['fail', 'fail_vault'] : ['did'];
    }
    $p['st']['vault'] = 'no';
    $us = $g['gang'];
    if (uw_free([$us, $them]) !== null) {
        return ['fail', 'fail_target'];
    }
    $did = uw_aim_both(function () use ($db, $us, $them, $now, $p): ?array {
        $all = big_gangs($us, $them);
        $lead = big_leader($us);
        if (count($all) !== 2 || $lead === null || uw_free([$us, $them], true) !== null || big_spare($all[$them]) < MCC_BIG_VAULT_LEAST || $db->value("SELECT 1 FROM `v4_big_jobs` WHERE `state` = 'plan' AND `kind` = 'vault' AND `target` = ? LIMIT 1", [$them]) !== null) {
            return null;
        }
        $due = $now + random_int(...MCC_BIG_JOB_WAIT);
        $p['st']['job'] = big_job_put('vault', (int)$all[$them]['city'], ['gang' => $us] + $all[$us], $them, (string)$all[$them]['gangNAME'], (int)$lead['userid'], $due);
        $p['st']['jobs'][] = $p['st']['job'];            // for uw_job_off(), whatever becomes of the plan
        $p['due'] = max($p['due'], $due + 86400);
        uw_aim_say($p, 'did_vault', $now);
        return uw_plan_keep($p) ? $p : string_no('');
    });
    $p = $did ?? $p;
    return ['did'];
}

/* ---- the war ---- */

function uw_step_war(array &$p, array $g, int $now): array
{
    global $db;
    [$us, $them] = [$g['gang'], $p['target']];
    $war = (int)($p['st']['war'] ?? 0);
    if ($war === 0) {                                                                // one that began by itself is as good as one of their own
        $war = $p['st']['war'] = (int)$db->value('SELECT `warID` FROM `gangwars` WHERE (`warDECLARER` = ? AND `warDECLARED` = ?) OR (`warDECLARER` = ? AND `warDECLARED` = ?) LIMIT 1', [$us, $them, $them, $us], 0);
        $war > 0 && $p['due'] = max($p['due'], $now + (MCC_WAR_DAYS + 1) * 86400);
    }
    if ($war > 0) {
        $w = $db->row('SELECT `a`, `state`, `ends` FROM `v4_wars` WHERE `id` = ?', [$war]);
        if ($w !== null && $w['state'] === 'on') {
            $p['due'] = max($p['due'], $now + 86400);
            return ['wait'];
        }
        unset($p['st']['war']);
        if ($w === null || $w['state'] === 'draw') {
            return ['fail', 'fail_war_draw'];
        }
        if ($w['state'] !== ((int)$w['a'] === $us ? 'a' : 'b')) {
            return ['fail', 'fail_war_lost'];
        }
        $p['st']['hurt'] = ($p['st']['hurt'] ?? 0) + 5;
        $p['st']['spoils'] = 3;
        return ['done', 'done_war'];
    }
    if (!empty($p['st']['nowar']) || isset(uw_pals($us)[$them])) {                       // a truce, or a friend: whoever means to go back on one does it at the table
        return ['fail', 'fail_war_no'];
    }
    if (uw_free([$them]) !== null) {
        return ['fail', 'fail_target'];
    }
    if ($p['aim'] === 'revenge') {                                                   // over a war that was their own idea: nobody may begin another so soon (war_bars()), and there is nothing to be had by asking
        $may = (int)$db->value("SELECT MAX(`ended`) FROM `v4_wars` WHERE `a` = ? AND `b` = ? AND `how` <> 'off'", [$us, $them], 0) + MCC_WAR_AGAIN;
        if ($may >= $now) {
            $p['due'] = max($p['due'], $may + 2 * 86400);
            $p['began'] = max($p['began'], $may - intdiv(MCC_UW_AIM_LONG, 2));       // and time enough after that for the war itself
            return ['wait'];
        }
    }
    if (!uw_aim_tries($p, $now)) {
        return ['wait', 'fail_war_no'];
    }
    if (uw_free([$us]) !== null || gang_close_gangs($us) || gang_close_gangs($them) || resident_wars() >= resident_wars_most()) {
        return ['wait', 'fail_war_busy'];                                            // not today
    }
    if (uw_war($us, $them, uw_line('aims', 'war_why', "war/{$p['id']}/{$p['tries']}")) !== null) {
        $p['st']['no'] = ($p['st']['no'] ?? 0) + 1;
        return $p['st']['no'] >= 3 ? ['fail', 'fail_war_no'] : ['did'];
    }
    $p['st']['war'] = (int)$db->value('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$us, $them], 0);
    $p['due'] = $now + (MCC_WAR_DAYS + 1) * 86400;
    uw_aim_say($p, 'did_war', $now);
    return ['did'];
}

/* ---- being spoken of, and being asked ---- */

/** Something large, by the ordinary way of robbing a till. A war that has been won since they began will do as well. */
function uw_step_job(array &$p, array $g, int $now): array
{
    global $db;
    $us = $g['gang'];
    if (!empty($p['st']['war_won'])) {
        return ['done', 'done_job_war'];
    }
    if (!empty($p['st']['job'])) {
        $j = $db->row('SELECT `state`, `took`, `name` FROM `v4_big_jobs` WHERE `id` = ?', [$p['st']['job']]);
        if ($j !== null && $j['state'] === 'plan') {
            return ['wait'];
        }
        unset($p['st']['job']);
        return match ($j['state'] ?? 'off') {
            'won' => ['done', 'done_job', ['shop' => (string)$j['name'], 'sum' => money_formatter((int)$j['took'])]],
            'lost' => ['fail', 'fail_job', ['shop' => (string)$j['name']]],
            default => uw_aim_job_off($p, $j, $now),
        };
    }
    if (big_shut() || !uw_aim_tries($p, $now) || uw_free([$us]) !== null) {
        return ['wait', 'fail_job_none'];
    }
    foreach ($db->all("SELECT `f`.`id`, `f`.`city`, COALESCE(`c`.`gang`, 0) AS `gang` FROM `v4_firms` AS `f` LEFT JOIN `v4_big_covers` AS `c` ON `c`.`firm` = `f`.`id` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`opened` < ? AND COALESCE(`c`.`gang`, 0) <> ?
        AND NOT EXISTS (SELECT 1 FROM `v4_big_jobs` AS `j` WHERE `j`.`kind` = 'till' AND `j`.`target` = `f`.`id` AND `j`.`at` > ?) ORDER BY `f`.`till` DESC, `f`.`id` LIMIT 4", [$now - 2 * 86400, $us, $now - MCC_BIG_JOB_REST]) as $d) {
        $args = ['a' => $us, 'b' => (int)$d['id']];
        if (big_cracked((int)$d['city']) || uw_free(array_values(array_filter([$us, (int)$d['gang']]))) !== null || string_robbery_bar($args) !== null) {
            continue;
        }
        $did = uw_aim_both(function () use ($args, $us, $now, $p): ?array {
            if (string_robbery_bar($args, true) !== null) {
                return null;
            }
            $f = big_firm($args['b']);
            $all = big_gangs($us);
            $lead = big_leader($us, (int)$f['owner']);
            if (!isset($all[$us]) || $lead === null || uw_free([$us], true) !== null) {
                return null;
            }
            $due = $now + random_int(...MCC_BIG_JOB_WAIT);
            $p['st']['job'] = big_job_put('till', $f['city'], ['gang' => $us] + $all[$us], $f['id'], (string)$f['name'], (int)$lead['userid'], $due);
            $p['st']['jobs'][] = $p['st']['job'];
            $p['due'] = max($p['due'], $due + 86400);
            uw_aim_say($p, 'did_job', $now, ['shop' => big_name($f['name'])]);
            return uw_plan_keep($p) ? $p : string_no('');
        });
        if ($did !== null) {
            $p = $did;
            return ['did'];
        }
    }
    return ['did'];
}

/** Nothing came of it: somebody paid, or somebody did not turn up. They look for another, three times. */
function uw_aim_job_off(array &$p, ?array $job, int $now): array
{
    $p['st']['offs'] = ($p['st']['offs'] ?? 0) + 1;
    uw_aim_say($p, (int)($job['took'] ?? 0) > 0 ? 'did_job_paid' : 'did_job_off', $now, ['shop' => (string)($job['name'] ?? 'the place'), 'sum' => money_formatter((int)($job['took'] ?? 0))]);
    return $p['st']['offs'] >= 3 ? ['fail', 'fail_job_none'] : ['did'];
}

/** A kindness: the wages at a company of theirs that is short of them, out of the kitty. */
function uw_step_gift(array &$p, array $g, int $now): array
{
    global $db;
    $us = $g['gang'];
    if (!uw_aim_ripe($p, $now) || !uw_aim_tries($p, $now) || uw_free([$us]) !== null) {
        return ['wait', 'fail_gift'];
    }
    $rent = resident_gang_rent($g['members'], $g['near']);
    $sum = (int)min(2 * $rent, $g['kitty'] - MCC_UW_AIM_KEEP * $rent);
    if ($sum < $rent / 2) {
        return ['wait', 'fail_gift'];
    }
    foreach ($db->all("SELECT `id` FROM `v4_firms` WHERE `npc` = 1 AND `state` = 'open' ORDER BY `city` = ? DESC, `till`, `id` LIMIT 4", [$g['city']]) as $d) {
        $did = uw_aim_both(function () use ($d, $us, $sum, $p, $now): ?array {
            $f = uw_aim_firm((int)$d['id']);
            if ($f === null || !uw_aim_pays($us, $f, $sum, uw_line('aims', 'diary_gift', "{$p['id']}/{$d['id']}"))) {
                return null;
            }
            big_respect($us, 6);
            $with = ['shop' => big_name($f['name']), 'sum' => money_formatter($sum)];
            uw_aim_say($p, 'done_gift', $now, $with, ['money' => $sum]);
            uw_note('gift', uw_aim_told('open_gift', "gift/{$p['id']}/{$p['tries']}", uw_aim_names($p, $with)), ['open' => 2, 'gang' => $us, 'city' => $f['city'], 'money' => $sum]);
            return uw_plan_keep($p) ? $p : string_no('');
        });
        if ($did !== null) {
            $p = $did;
            return ['done'];
        }
    }
    return ['wait', 'fail_gift'];
}

/** Somebody else's rent: out of their kitty and into that of a gang which is behind with it, or near enough. */
function uw_step_help(array &$p, array $g, int $now): array
{
    global $db;
    $us = $g['gang'];
    if (!uw_aim_ripe($p, $now) || !uw_aim_tries($p, $now) || uw_free([$us]) !== null) {
        return ['wait', 'fail_help'];
    }
    $rent = resident_gang_rent($g['members'], $g['near']);
    $sum = (int)min(2 * $rent, $g['kitty'] - MCC_UW_AIM_KEEP * $rent);
    if ($sum < $rent / 2) {
        return ['wait', 'fail_help'];
    }
    foreach ($db->all('SELECT `gang`, `broke` FROM `v4_resident_gangs` WHERE `gang` NOT IN (?, ?) AND `members` >= 4 ORDER BY `broke` DESC, `kitty`, `gang` LIMIT 4', [$us, $g['foe']]) as $d) {
        $them = (int)$d['gang'];
        if (gang_war_between($us, $them) || uw_free([$us, $them]) !== null) {
            continue;
        }
        $did = uw_aim_both(function () use ($us, $them, $sum, $p, $now, $g): ?array {
            gang_lock('SELECT `gangID` FROM `gangs` WHERE `gangID` IN (%s) ORDER BY `gangID` FOR UPDATE', 'gangID', [$us, $them]);
            if (uw_free([$us, $them], true) !== null || !uw_kitty($us, -$sum)) {
                return null;
            }
            uw_kitty($them, $sum) || string_no('');
            $with = ['other' => uw_name($them), 'sum' => money_formatter($sum)];
            $p['st']['helped'] = $them;
            uw_aim_say($p, 'done_help', $now, $with, ['money' => $sum, 'other' => $them]);
            uw_note('gift', uw_aim_told('open_help', "help/{$p['id']}/{$p['tries']}", uw_aim_names($p, $with)), ['open' => 1, 'gang' => $us, 'other' => $them, 'city' => $g['city'], 'money' => $sum]);
            return uw_plan_keep($p) ? $p : string_no('');
        });
        if ($did !== null) {
            $p = $did;
            function_exists('uw_trust') && uw_trust($us, $them, 25, $g['name'] . ' paid the rent when it was due');
            return ['done'];
        }
    }
    return ['wait', 'fail_help'];
}

/** Everybody at one table, asked by them. While there is no table to be had, two friends who come to supper are one. */
function uw_step_table(array &$p, array $g, int $now): array
{
    $us = $g['gang'];
    if (!uw_aim_ripe($p, $now)) {
        return ['wait'];
    }
    if (function_exists('uw_table_call') && empty($p['st']['table']) && uw_free([$us]) === null && uw_aim_tries($p, $now) && uw_table_call(0, $g['city'], $now, 'They were asked to supper, and told who else was coming') === null) {
        $p['st']['table'] = 1;
        return ['done', 'done_table'];
    }
    if (count(uw_aim_friends($us)) >= 2) {
        return ['done', 'done_table_two'];
    }
    if (empty($p['st']['asked']) || uw_aim_tries($p, $now)) {
        $p['st']['asked'] = 1;
        $q = ['tries' => 1] + $p;                                                    // one more friend, then
        unset($q['st']['last']);
        if (uw_step_friend($q, $g, $now)[0] === 'done') {
            return ['done', 'done_table_two'];
        }
        return ['did'];
    }
    return ['wait'];
}

/** Still so, after some days: whatever it was. */
function uw_step_hold(array &$p, array $g, int $now): array
{
    $us = $g['gang'];
    // what a war was won for: a shop at a time
    if (($p['st']['spoils'] ?? 0) > 0 && $p['target'] > 0 && uw_aim_tries($p, $now)) {
        $p['st']['spoils']--;
        $q = ['aim' => 'revenge'] + $p;
        foreach (big_shut() || uw_free([$us, $p['target']]) !== null ? [] : array_slice(uw_aim_doors($q, false), 0, 12) as $d) {
            if ((int)$d['gang'] === $p['target'] && ($p['aim'] !== 'city' || (int)$d['city'] === $p['city']) && !big_cracked((int)$d['city']) && ($shop = uw_aim_take($p, $g, (int)$d['id'], $p['target'])) !== null) {
                uw_aim_say($p, 'did_spoils', $now, ['shop' => $shop]);
                return ['did'];
            }
        }
        return ['did'];
    }
    if (!uw_aim_ripe($p, $now) && $p['aim'] !== 'revenge') {
        return in_array($p['aim'], ['city', 'trade'], true) && $p['target'] > 0 && $now >= (int)($p['st']['last'] ?? $p['st']['from'] - 86400) + 86400 && uw_aim_back($p, $g, $now) ? ['did'] : ['wait'];
    }
    $so = match ($p['aim']) {
        'city' => array_key_first(uw_aim_order($town = uw_aim_towns($p['city'])[$p['city']])) === $us && !uw_aim_players($town),
        'trade' => ($n = ($t = uw_aim_trade($p['trade']))['by'][$us] ?? 0) >= $p['st']['goal'] - 1 && $n === max([0, ...$t['by']]),
        'revenge' => true,
        'name' => $g['respect'] >= uw_aim_forgotten((int)($p['st']['arg'][0] ?? 0), $p['began'], $now) + 3 && 10 * $g['members'] >= 9 * ($p['st']['arg'][1] ?? 0),
        'chair' => count(uw_aim_friends($us)) >= (empty($p['st']['table']) ? 2 : 1),
    };
    return $so ? ['done'] : ['wait', "fail_hold_{$p['aim']}"];
}

/** Whoever had it before wants it back, and comes for a door of theirs: once a day while they are keeping it, and not every day. Whether one went. */
function uw_aim_back(array &$p, array $g, int $now): bool
{
    global $db;
    $p['st']['last'] = $now;
    $them = big_shut() ? null : uw_gang($p['target']);
    if ($them === null || !uw_aim_dice(50 + (int)max(-15, min(15, 12 * log(max(1, $them['members'] * $them['near']) / max(1, $g['members'] * $g['near']))))) || uw_free([$g['gang'], $them['gang']]) !== null) {
        return false;
    }
    [$sql, $with] = $p['aim'] === 'city' ? ['`city` = ?', $p['city']] : ['`kind` = ?', $p['trade']];
    foreach ($db->all("SELECT `f`.`id`, `f`.`city` FROM `v4_big_covers` AS `c` INNER JOIN `v4_firms` AS `f` ON `f`.`id` = `c`.`firm` WHERE `c`.`gang` = ? AND `f`.{$sql} AND `f`.`state` = 'open' AND `f`.`npc` = 1 ORDER BY `c`.`since` DESC, `c`.`firm` LIMIT 2", [$g['gang'], $with]) as $d) {
        $q = $p;
        if (!big_cracked((int)$d['city']) && ($shop = uw_aim_take($q, $them, (int)$d['id'], $g['gang'])) !== null) {
            $p['st']['got'] = max(0, ($p['st']['got'] ?? 0) - 1);
            uw_aim_say($p, 'did_back', $now, ['shop' => $shop]);
            return true;
        }
    }
    return false;
}

/** What is left of so much respect when nothing is done for it: every Monday the city forgets a part (resident_gang_turn()). */
function uw_aim_forgotten(int $respect, int $from, int $now): int
{
    $monday = fn (int $t): int => (int)strtotime('monday this week', $t);
    for ($n = min(6, (int)round(($monday($now) - $monday($from)) / (7 * 86400))); $n > 0; $n--) {
        $respect += (int)round((MCC_GANG_START_RESPECT - $respect) / MCC_RESIDENT_GANG_FORGET);
    }
    return $respect;
}

/* ---- what the others are shown ---- */

/** One sentence with the whole truth in it. */
function uw_aim_want(array $p): string
{
    return uw_line('aims', "want_{$p['aim']}" . ($p['aim'] === 'city' && $p['target'] === 0 ? '_open' : ''), (string)$p['id'], uw_aim_names($p));
}

/** A plan as the owner's room draws it. Plain text, all of it. */
function uw_plan_shown(array $p): array
{
    $stages = [];
    foreach (MCC_UW_AIMS[$p['aim']] as $i => $s) {
        $stages[] = [uw_line('aims', "stage_{$s}", ''), $i < $p['stage'] || $p['how'] === 'won' ? 'done' : ($i === $p['stage'] && $p['ended'] === 0 ? 'now' : 'next')];
    }
    return ['aim' => $p['aim'], 'title' => uw_line('aims', "title_{$p['aim']}", '', uw_aim_names($p)), 'want' => uw_aim_want($p), 'stages' => $stages, 'stage' => $stages[$p['stage']][0], 'score' => $p['score'], 'due' => $p['due'], 'why' => $p['why'], 'history' => $p['st']['hist']];
}

/** What the city may guess of it: that they want something, and about how loudly. Never whom, where, or what comes next. */
function uw_rumour(array $p): string
{
    $late = $p['stage'] >= 3;
    return uw_line('aims', $late ? "late_rumour_{$p['aim']}" : "rumour_{$p['aim']}", "{$p['id']}/" . (int)$late, ['gang' => uw_name($p['gang'])]);
}

/* ---- what they hear from the others ---- */

uw_think('aim', 50, 'uw_aim_turn');

uw_heard('war_won', function (array $x): void {
    $p = uw_plan((int)$x['gang']);
    if ($p !== null) {
        $ours = $p['target'] === (int)$x['other'];
        uw_plan_push((int)$x['gang'], $ours ? 15 : 6, $ours ? '' : uw_line('aims', 'heard_war_won', "{$p['id']}/" . count($p['st']['hist'])));
        if ($p['aim'] === 'name') {
            $p = uw_plan((int)$x['gang']);
            $p['st']['war_won'] = 1;
            uw_plan_keep($p);
        }
    }
});
uw_heard('war_lost', function (array $x): void {
    $p = uw_plan((int)$x['gang']);
    uw_aim_wronged((int)$x['gang'], (int)$x['other'], 'lost');
    if ($p !== null) {
        uw_plan_push((int)$x['gang'], -10, $p['target'] === (int)$x['other'] ? '' : uw_line('aims', 'heard_war_lost', "{$p['id']}/" . count($p['st']['hist'])));
    }
});
uw_heard('betrayed', function (array $x): void {
    uw_aim_wronged((int)$x['other'], (int)$x['gang'], 'betrayed');
    $p = uw_plan((int)$x['other']);
    if ($p !== null && (int)($p['st']['friend'] ?? 0) === (int)$x['gang']) {
        unset($p['st']['friend']);
        uw_plan_keep($p);
        uw_plan_push((int)$x['other'], -8, uw_line('aims', 'heard_betrayed', "{$p['id']}/" . count($p['st']['hist'])));
    }
});
uw_heard('split', function (array $x): void {
    (int)($x['other'] ?? 0) > 0 && uw_aim_wronged((int)$x['gang'], (int)$x['other'], 'split');
    uw_plan_push((int)$x['gang'], -12, uw_line('aims', 'heard_split', (string)$x['gang']));
});
uw_heard('raid', function (array $x): void {
    uw_plan_push((int)$x['gang'], -8, uw_line('aims', 'heard_raid', (string)($x['case'] ?? $x['gang'])));
});
uw_heard('convicted', function (array $x): void {
    uw_plan_push((int)$x['gang'], -15, uw_line('aims', 'heard_convicted', (string)($x['case'] ?? $x['gang'])));
});
uw_heard('coup', function (array $x): void {                                         // whoever has the chair now may have other ideas
    $p = uw_plan((int)$x['gang']);
    if ($p !== null && crc32("aim/coup/{$p['id']}/" . (int)($x['who'] ?? 0)) % 2 === 0) {
        uw_plan_end((int)$x['gang'], 'left', uw_line('aims', 'end_coup', (string)$p['id'], uw_aim_names($p)), time());
    } elseif ($p !== null) {
        uw_plan_push((int)$x['gang'], -5, uw_line('aims', 'heard_coup', (string)$p['id']));
    }
});
uw_heard('peace', function (array $x): void {
    $gangs = array_map('intval', (array)($x['gangs'] ?? []));
    foreach ($gangs ? uw_plans() : [] as $gang => $p) {
        if ($p['target'] > 0 && in_array($gang, $gangs, true) && in_array($p['target'], $gangs, true)) {
            if ($p['aim'] === 'revenge') {
                uw_plan_end($gang, 'left', uw_line('aims', 'end_peace', (string)$p['id'], uw_aim_names($p)), time());
                uw_aim_mark($gang, ['hurt' => null]);
            } else {                                                                 // they may still want the city, by asking nicely
                $p['st']['nowar'] = 1;
                uw_aim_say($p, 'heard_peace', time());
                uw_plan_keep($p);
            }
        }
    }
});
uw_heard('gone', function (array $x): void {
    uw_plan_end((int)$x['gang'], 'gone', empty($x['small']) ? 'There is nobody left to want it.' : 'There are not enough of them left to want anything much.', time());
});

/** Who did what to them, remembered for when they next make up their minds. A players' gang is never remembered for anything: whoever it is has to be one of residents'. */
function uw_aim_wronged(int $gang, int $by, string $how): void
{
    global $db;
    if ($db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?', [$by]) !== null) {
        uw_aim_mark($gang, ['hurt' => [$by, $how, time()]]);
    }
}

/* ---- the wars that are over ---- */

/**
 * Every war a thinking gang was in is told of once when it is over: war_won and war_lost, ['gang', 'other', 'war', 'players' => whether the other is a players' gang]. In $st: 'last', the last one looked at, and 'on', those that were still going then.
 * What is over before this first looked is history.
 */
function uw_wars_clock(array &$st, int $now): ?int
{
    global $db;
    $first = !isset($st['last']);
    $last = (int)($st['last'] ?? 0);
    $rows = $first ? $db->all("SELECT `id`, `a`, `b`, `state` FROM `v4_wars` WHERE `state` = 'on' ORDER BY `id`") : $db->all('SELECT `id`, `a`, `b`, `state` FROM `v4_wars` WHERE `id` > ? ORDER BY `id` LIMIT 200', [$last]);
    $on = array_map('intval', $st['on'] ?? []);
    if ($on) {
        $rows = [...$db->all('SELECT `id`, `a`, `b`, `state` FROM `v4_wars` WHERE `id` IN (' . implode(', ', $on) . ') ORDER BY `id`'), ...$rows];
    }
    $st = ['last' => $first ? (int)$db->value('SELECT MAX(`id`) FROM `v4_wars`', [], 0) : max([$last, ...array_map('intval', array_column($rows, 'id'))]), 'on' => array_map('intval', array_column(array_filter($rows, fn (array $w): bool => $w['state'] === 'on'), 'id'))];
    // written down before anybody is told: whatever goes wrong in the telling, nobody hears it twice
    $db->exec("UPDATE `v4_uw_marks` SET `st` = ? WHERE `key` = 'wars'", [uw_pack($st)]);
    $big = uw_gangs(true);
    foreach ($rows as $w) {
        if (!in_array($w['state'], ['a', 'b'], true)) {
            continue;
        }
        [$won, $lost] = $w['state'] === 'a' ? [(int)$w['a'], (int)$w['b']] : [(int)$w['b'], (int)$w['a']];
        foreach (['war_won' => [$won, $lost], 'war_lost' => [$lost, $won]] as $what => [$gang, $other]) {
            if (isset($big[$gang])) {
                uw_happened($what, ['gang' => $gang, 'other' => $other, 'war' => (int)$w['id'], 'players' => !isset($big[$other]) && $db->value('SELECT 1 FROM `v4_resident_gangs` WHERE `gang` = ?', [$other]) === null && $db->value('SELECT 1 FROM `gangs` WHERE `gangID` = ?', [$other]) !== null]);
            }
        }
    }
    return null;
}
uw_clock('wars', 1800, 'uw_wars_clock');
