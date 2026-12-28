<?php
declare(strict_types=1);

/**
 * LMCodes: those who have had enough of Old Man Harrow. The harder he squeezes, the further up this they come, by the heat (MCC_HARROW_HEAT, Harrow.php):
 *
 *   mutters, hides    no work for this file: whoever is not loyal hands over less and less (harrow_part(), harrow_street_pays())
 *   plots             three to six of them get together: Dons who are residents, gangs of residents, people with a good deal put by (and not so much that they cannot be bought: harrow_rich_from()), the least loyal first. It ripens for two to three days
 *   strike            they stop hiding it. Most pay nothing, for three days at the most or until he comes down
 *
 * HOW IT ENDS. A plot comes to nothing when he comes down to what they ask (and is held to it for some days, whether he said so or not), when the city has calmed down, or when half of them have fallen away: a word in the right ear, money, a cell (HarrowHcci.php), or simply because they lost their
 * office, left the city or thought again. Otherwise a part of the vault goes (MCC_HARROW_LOSS): a little of it to them, and the rest is lost. He keeps to what they ask for a week (`cap`, `cap_until`), the heat drops, and everybody
 * pays again. A strike ends the same way when it has run its time. It always mends by itself. No office, gang or company changes hands by any of this.
 *
 * ONLY RESIDENTS, and none a player counts on (string_free()), or who owns a company with a player in it, or whose gang has one. That is asked again every hour, and whoever it is no longer true of is out of it.
 *
 * WHAT IS DECIDED BY CHANCE is decided by crc32 of numbers, so it is the same however often it is looked at.
 *
 * WHEN THE CLOCK STANDS STILL so does the plot: an hour that nobody lived through is added to when it is due.
 *
 * In v4_harrow_plots: `slot` 'on' while it is (unique), `first` how many they were, `took` what it cost him, `st`: 'kind' plot or strike, 'asks' percent, 'rate' when it began, 'seen' the last look, 'in' => [seat, from 1 => one of them:
 * 'k' don, gang or man, 'id' (a gang's own number for a gang), 'boss', 'name', 'city', 'temper', 'loyal', 'known' (from when his ears have the name), 'word' 0 or 1, 'out' '' or why].
 * Locks: people, gangs, v4_harrow_payers, the plot, v4_harrow.
 */
const MCC_HARROW_PLOT_HEADS = [3, 6];
const MCC_HARROW_PLOT_RIPE = [48, 24];     // hours before it comes to something, and up to so many more
const MCC_HARROW_PLOT_REST = 4 * 86400;    // from the end of one to the beginning of the next
const MCC_HARROW_PLOT_LOYAL = [45, 50];    // whoever is under the first may join, and whoever is over the second thinks again
const MCC_HARROW_PLOT_ASKS = [10, 4];      // percent they ask for: from here, so many steps. Or a few less than they pay
const MCC_HARROW_PLOT_CALM = 450;          // under this heat nobody can remember what it was about
const MCC_HARROW_LOSS = 25;                // percent of the vault that goes when they get their way...
const MCC_HARROW_LOSS_SHARE = 20;          // ...and of that, at most, what they have of it themselves:
const MCC_HARROW_LOSS_EACH = [2, 3];       // no more than so many days' work for one of them, or days of rent for a gang
const MCC_HARROW_WORD = [7 * 86400, 4 * 86400];      // how long he has to keep to it: when they made him, and when he offered
const MCC_HARROW_STRIKE = [48, 24];        // hours it lasts, and up to so many more
const MCC_HARROW_STRIKE_MENDS = 500;       // of those who refuse, so many pay again on the spot when it is over. The others in their own time, a day or two
const MCC_HARROW_PLOT_AFTER = ['won' => [0, 150], 'struck' => [0, 150], 'peace' => [0, 120], 'down' => [0, 120], 'calm' => [80, 400], 'nothing' => [120, 1000]];      // the heat after: so much less, and no more than this. 'calm': it blew over, and he gave nobody his word
const MCC_HARROW_PLOT_LAG = 2 * 86400;     // for so long after he came down nothing begins that only the old rate could have begun: the heat follows in a day or two
/** Whether a word is enough, in a hundred. */
const MCC_HARROW_WORDS = ['nervy' => 80, 'kind' => 60, 'sly' => 50, 'cold' => 35, 'hot' => 15, 'proud' => 10];

/** One of several lines, always the same one for the same $seed. $where: 'lines' for the street, 'room' for his room. */
function harrow_plot_words(string $where, string $key, string $seed, array $with = []): string
{
    static $words = null;
    $words ??= require dirname(__DIR__) . '/harrow/plots.php';
    $all = $words[$where][$key];
    return strtr($all[crc32($seed) % count($all)], array_combine(array_map(fn (string $k): string => "{{$k}}", array_keys($with)), array_map(strval(...), $with)));
}

function harrow_plot_unpack(?array $row): ?array
{
    if ($row === null) {
        return null;
    }
    foreach (['id', 'began', 'due', 'ended', 'first', 'took'] as $k) {
        $row[$k] = (int)$row[$k];
    }
    $row['st'] = firm_unpack_st((string)$row['st']) + ['kind' => 'plot', 'asks' => MCC_HARROW_FAIR, 'rate' => 0, 'seen' => 0, 'in' => []];
    return $row;
}

/** The one that is on, or null: its row, with `st` unpacked. One query, kept for the request. */
function harrow_plot(bool $fresh = false): ?array
{
    global $db;
    static $kept = false;
    if ($kept === false || $fresh) {
        $kept = harrow_plot_unpack($db->row("SELECT * FROM `v4_harrow_plots` WHERE `slot` = 'on'"));
    }
    return $kept;
}

/** Those who are still in it: seat => them. */
function harrow_plot_in(array $p): array
{
    return array_filter($p['st']['in'], fn (array $m): bool => $m['out'] === '');
}

/** How many have to be left. */
function harrow_plot_needs(array $p): int
{
    return max(2, intdiv($p['first'] + 1, 2));
}

/** Its row under the lock, as it is now; whoever comes too late is told no. */
function harrow_plot_hold(int $id): array
{
    global $db;
    $p = harrow_plot_unpack($db->row("SELECT * FROM `v4_harrow_plots` WHERE `id` = ? AND `slot` = 'on' FOR UPDATE", [$id]));
    return $p ?? string_no('That is over already.');
}

function harrow_plot_keep(array $p): void
{
    global $db;
    $db->exec('UPDATE `v4_harrow_plots` SET `due` = ?, `first` = ?, `st` = ? WHERE `id` = ?', [$p['due'], $p['first'], firm_pack($p['st']), $p['id']]);
}

/** Those who pay in the name of these seats start or stop plotting. */
function harrow_plot_state(array $seats, bool $plots): void
{
    global $db;
    foreach (['man' => ['don', 'man'], 'gang' => ['gang']] as $kind => $of) {
        $ids = array_map(fn (array $m): int => (int)$m['id'], array_filter($seats, fn (array $m): bool => in_array($m['k'], $of, true)));
        sort($ids);
        $ids && $db->exec('UPDATE `v4_harrow_payers` SET `state` = ' . ($plots ? "'plots'" : "IF(`loyal` < 35, 'hides', 'pays')") . ' WHERE `kind` = ? AND `id` IN (' . implode(', ', $ids) . ')' . ($plots ? '' : " AND `state` = 'plots'"), [$kind]);
    }
}

/* ---- who ---- */

/** Whoever has an office this week and is a resident: userid => city. */
function harrow_plot_dons(): array
{
    global $db;
    return array_map(intval(...), array_column($db->all('SELECT `t`.`userid`, `t`.`city` FROM `v4_hall_terms` AS `t` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `t`.`userid` AND `r`.`state` = 1 WHERE `t`.`week` = ? AND `t`.`ousted` = 0 AND `t`.`closed` = 0 ORDER BY `t`.`city`', [turf_week()]), 'city', 'userid'));
}

/** Everybody who might, the least loyal first: ['don' => [...], 'gang' => [...], 'man' => [...]], as they go into 'in'. All by index, a few dozen of each. */
function harrow_plot_might(int $rate): array
{
    global $db;
    $least = MCC_HARROW_PLOT_LOYAL[0];
    $dons = harrow_plot_dons();
    $cols = '`r`.`userid` AS `id`, `r`.`userid` AS `boss`, `u`.`username` AS `name`, `r`.`home` AS `city`, `r`.`temper`, `p`.`loyal`';
    $who = 'INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = %s AND `r`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0';
    $pays = "INNER JOIN `v4_harrow_payers` AS `p` ON `p`.`kind` = 'man' AND `p`.`id` = `r`.`userid` AND `p`.`loyal` < {$least}";
    $out = ['don' => [], 'gang' => [], 'man' => []];
    // a Don with nothing put by is on nobody's list, and thinks what somebody like that would think
    foreach ($dons ? $db->all("SELECT {$cols}, COALESCE(`s`.`clout`, 0) AS `clout` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 LEFT JOIN `v4_harrow_payers` AS `p` ON `p`.`kind` = 'man' AND `p`.`id` = `r`.`userid` LEFT JOIN `v4_resident_sway` AS `s` ON `s`.`userid` = `r`.`userid`
        WHERE `r`.`userid` IN (" . implode(', ', array_keys($dons)) . ') AND `r`.`state` = 1') : [] as $d) {
        $d['loyal'] ??= harrow_leans((int)$d['id'], (string)$d['temper'], (int)$d['clout'], 0, $rate);
        $d['city'] = $dons[(int)$d['id']];
        (int)$d['loyal'] < $least && $out['don'][] = $d;
    }
    $out['gang'] = $db->all("SELECT `x`.`gang` AS `id`, `r`.`userid` AS `boss`, `g`.`gangNAME` AS `name`, `x`.`city`, `r`.`temper`, `q`.`loyal` FROM (SELECT `id`, `loyal` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `loyal` < {$least} ORDER BY `loyal`, `id` LIMIT 12) AS `q`
        INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `q`.`id` INNER JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` " . sprintf($who, '`g`.`gangPRESIDENT`') . ' ORDER BY `q`.`loyal`, `x`.`gang`');
    $out['man'] = $db->all("SELECT {$cols} FROM (SELECT `userid` FROM `v4_resident_means` WHERE `worth` < ? ORDER BY `worth` DESC LIMIT 120) AS `m` " . sprintf($who, '`m`.`userid`') . " {$pays} ORDER BY `p`.`loyal`, `r`.`userid` LIMIT 30", [harrow_rich_from()]);      // the richest have better things to do, and nobody could buy them out of it
    $bosses = array_map(fn (array $m): int => (int)$m['boss'], array_merge(...array_values($out)));
    $free = string_free($bosses);
    $spared = $bosses ? harrow_spared($bosses) : [];
    $seen = [];
    foreach ($out as $k => $all) {
        usort($all, fn (array $a, array $b): int => [(int)$a['loyal'], (int)$a['id']] <=> [(int)$b['loyal'], (int)$b['id']]);
        $out[$k] = [];
        foreach ($all as $m) {
            $boss = (int)$m['boss'];
            if (!isset($free[$boss]) || isset($spared[$boss]) || isset($seen[$boss]) || ($k === 'gang' && string_players_in([(int)$m['id']]))) {
                continue;
            }
            $seen[$boss] = true;
            $name = $k === 'gang' ? resident_plain(gang_plain((string)$m['name'])) : resident_plain((string)$m['name']);
            $out[$k][] = ['k' => $k, 'id' => (int)$m['id'], 'boss' => $boss, 'name' => $name, 'city' => (int)$m['city'], 'temper' => (string)$m['temper'], 'loyal' => (int)$m['loyal'], 'known' => 0, 'word' => 0, 'out' => ''];
        }
    }
    return $out;
}

/** Whom it is made of: two Dons and two gangs at most while there are others, three to six altogether. Fewer than three is not a plot. */
function harrow_plot_pick(int $id, int $rate): array
{
    $might = harrow_plot_might($rate);
    [$least, $most] = MCC_HARROW_PLOT_HEADS;
    $n = $least + crc32("harrow/plot/{$id}") % ($most - $least + 1);
    $in = [...array_splice($might['don'], 0, 2), ...array_splice($might['gang'], 0, 2)];
    $in = array_slice([...array_slice($in, 0, max(2, $n - 1)), ...$might['man'], ...$might['gang'], ...$might['don']], 0, $n);
    return $in ? array_combine(range(1, count($in)), $in) : [];
}

/** Who is out of it, and why: seat => 'gone' (no longer who they were, or a player has come into it) or 'thought'. With what they think now put in $p. Six questions, and one for each gang. */
function harrow_plot_lost(array &$p): array
{
    global $db;
    $in = harrow_plot_in($p);
    if (!$in) {
        return [];
    }
    $gangs = array_map(fn (array $m): int => $m['id'], array_filter($in, fn (array $m): bool => $m['k'] === 'gang'));
    $boss = $gangs ? array_map(intval(...), array_column($db->all('SELECT `g`.`gangID`, `g`.`gangPRESIDENT` FROM `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` WHERE `g`.`gangID` IN (' . implode(', ', $gangs) . ')'), 'gangPRESIDENT', 'gangID')) : [];
    $people = [];
    foreach ($in as $seat => $m) {
        $people[$seat] = $m['k'] === 'gang' ? $boss[$m['id']] ?? 0 : $m['id'];
        $p['st']['in'][$seat]['boss'] = $people[$seat];
    }
    $ids = implode(', ', $people);
    $here = array_flip(array_map(intval(...), array_column($db->all("SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` AND `u`.`user_level` = 0 WHERE `r`.`userid` IN ({$ids}) AND `r`.`state` = 1"), 'userid')));
    $free = string_free($people);
    $spared = harrow_spared($people);
    $dons = harrow_plot_dons();
    $loyal = [];
    foreach ($db->all("SELECT `kind`, `id`, `loyal` FROM `v4_harrow_payers` WHERE (`kind` = 'man' AND `id` IN ({$ids})) OR (`kind` = 'gang' AND `id` IN (" . (implode(', ', $gangs) ?: '0') . '))') as $r) {
        $loyal[$r['kind'] === 'gang' ? 'gang' : 'man'][(int)$r['id']] = (int)$r['loyal'];
    }
    $out = [];
    foreach ($in as $seat => $m) {
        $who = $people[$seat];
        $now = $p['st']['in'][$seat]['loyal'] = $loyal[$m['k'] === 'gang' ? 'gang' : 'man'][$m['id']] ?? $m['loyal'];
        if (!isset($here[$who], $free[$who]) || isset($spared[$who]) || ($m['k'] === 'don' && ($dons[$who] ?? 0) !== $m['city']) || ($m['k'] === 'gang' && string_players_in([$m['id']]))) {
            $out[$seat] = 'gone';
        } elseif ($now >= MCC_HARROW_PLOT_LOYAL[1]) {
            $out[$seat] = 'thought';
        }
    }
    return $out;
}

/* ---- the hour ---- */

/** Once an hour, after the heat has moved: one begins, or goes on, or is over. One short transaction, or two. */
function harrow_plot_hour(int $now): void
{
    try {
        harrow(true);
        $p = harrow_plot(true);
        $p === null ? harrow_plot_begin($now) : harrow_plot_goes($p, $now);
    } catch (DomainException) {                                        // somebody else has just ended it
    } finally {
        harrow_plot(true);
        harrow(true);
    }
}

/** Percent they ask for: about what everybody is used to, and always less than they pay. */
function harrow_plot_asks(int $id, int $rate): int
{
    [$from, $steps] = MCC_HARROW_PLOT_ASKS;
    return max(0, min($from + crc32("harrow/asks/{$id}") % $steps, $rate - 3));
}

/** Whether there is one to begin, and then it does. */
function harrow_plot_begin(int $now): void
{
    global $db;
    $h = harrow();
    $rate = harrow_rate($now);
    $mood = harrow_mood($h['heat']);
    if ($rate < 1 || !in_array($mood, ['plots', 'strike'], true)) {
        return;
    }
    if ($h['rate_was'] > $h['rate'] && $h['rate_at'] > $now - MCC_HARROW_PLOT_LAG && !in_array(harrow_mood(harrow_heat_of($rate)), ['plots', 'strike'], true)) {
        return;                                                       // he has only just come down, and the city has not got over it yet
    }
    $last = $db->row('SELECT `id`, `ended` FROM `v4_harrow_plots` ORDER BY `id` DESC LIMIT 1');
    if ($last !== null && (int)$last['ended'] > $now - MCC_HARROW_PLOT_REST) {
        return;
    }
    $id = (int)($last['id'] ?? 0) + 1;                                // what is decided by it is decided before it has a row
    $in = harrow_plot_pick($id, $rate);
    if (count($in) < MCC_HARROW_PLOT_HEADS[0]) {
        return;
    }
    $strike = $mood === 'strike';
    $ripe = harrow_plot_ripe($id, $strike);
    $turn = array_keys($in);
    usort($turn, fn (int $a, int $b): int => crc32("harrow/ear/{$id}/{$a}") <=> crc32("harrow/ear/{$id}/{$b}"));
    $ears = hcci()['grade'];                                          // the HCCI hears of it sooner
    foreach ($turn as $i => $seat) {                                   // his ears have one name at once, and the last of them with an evening to spare
        $in[$seat]['known'] = $now + (int)($i * $ripe * 0.75 / (1 + $ears) / max(1, count($in) - 1));
    }
    $st = ['kind' => $strike ? 'strike' : 'plot', 'asks' => harrow_plot_asks($id, $rate), 'rate' => $rate, 'seen' => $now, 'in' => $in];
    $db->transaction(function () use ($db, $id, $in, $now, $ripe, $st, $strike): void {
        harrow_plot_state($in, true);
        if ($db->exec("INSERT IGNORE INTO `v4_harrow_plots` (`id`, `slot`, `began`, `due`, `first`, `st`) VALUES (?, 'on', ?, ?, ?, ?)", [$id, $now, $now + $ripe, count($in), firm_pack($st)]) !== 1) {
            string_no('There is one on already.');
        }
        if ($strike) {
            harrow_plot_open($id, $now + $ripe);
        } else {
            harrow_note('plot', harrow_plot_words('room', 'begins', (string)$id, ['n' => count($in)]));
        }
    });
}

/** How long it takes, in seconds. */
function harrow_plot_ripe(int $id, bool $strike): int
{
    [$least, $more] = $strike ? MCC_HARROW_STRIKE : MCC_HARROW_PLOT_RIPE;
    return $least * 3600 + crc32(($strike ? 'harrow/strike/' : 'harrow/ripe/') . $id) % ($more * 3600);
}

/** They stop hiding it. Everybody hears of that. */
function harrow_plot_open(int $id, int $until): void
{
    global $db;
    harrow_note('strike', harrow_plot_words('room', 'strike', (string)$id));
    string_tell('refusal', harrow_plot_words('lines', 'strike', (string)$id), 0);
    $db->exec('UPDATE `v4_harrow` SET `strike` = ? WHERE `id` = 1', [$until]);
}

/** One that is on, an hour later. */
function harrow_plot_goes(array $p, int $now): void
{
    global $db;
    $h = harrow();
    $strike = $p['st']['kind'] === 'strike';
    $still = max(0, $now - $p['st']['seen'] - 2 * 3600);              // nobody lived through this: neither did they
    if ($p['st']['seen'] > 0 && $still > 0) {
        $p['due'] += $still;
        foreach ($p['st']['in'] as &$m) {
            $m['known'] += $m['known'] > $p['st']['seen'] ? $still : 0;
        }
        unset($m);
    }
    $p['st']['seen'] = $now;
    $lost = harrow_plot_lost($p);
    foreach ($lost as $seat => $why) {
        $p['st']['in'][$seat]['out'] = $why;
    }
    $left = count(harrow_plot_in($p));
    $how = match (true) {
        harrow_rate($now) <= $p['st']['asks'] => 'down',
        $strike => $now >= $p['due'] ? 'struck' : '',
        $left < harrow_plot_needs($p) => 'nothing',
        $h['heat'] < MCC_HARROW_PLOT_CALM => 'down',
        $now >= $p['due'] => 'won',
        default => '',
    };
    if ($how !== '') {
        harrow_plot_end($p, $how, $now);
        return;
    }
    $opens = !$strike && harrow_mood($h['heat']) === 'strike';
    $db->transaction(function () use ($db, $p, $lost, $opens, $strike, $still, $now): void {
        harrow_plot_state(array_intersect_key($p['st']['in'], $lost), false);
        harrow_plot_hold($p['id']);
        if ($opens) {
            $p['st']['kind'] = 'strike';
            $p['due'] = $now + harrow_plot_ripe($p['id'], true);
        }
        harrow_plot_keep($p);
        foreach ($lost as $seat => $why) {
            $m = $p['st']['in'][$seat];
            $m['known'] <= $now && harrow_note('plot', harrow_plot_words('room', "out_{$why}", "{$p['id']}/{$seat}", ['who' => $m['name']]), harrow_plot_ref($m));
        }
        if ($opens) {
            harrow_plot_open($p['id'], $p['due']);
        } elseif ($strike && $still > 0) {
            $db->exec('UPDATE `v4_harrow` SET `strike` = ? WHERE `id` = 1', [$p['due']]);
        }
    });
}

/** Who a line is about, for harrow_note(). */
function harrow_plot_ref(array $m): array
{
    return $m['k'] === 'gang' ? ['gang' => $m['id'], 'city' => $m['city']] : ['who' => $m['id'], 'city' => $m['city']];
}

/* ---- the end of it ---- */

/** What the plotters have of what went: a little each, as long as they can be given it by the rules of any other gift (harrow_spend_on()). $pool is all there is of it. What was given. In the transaction. */
function harrow_plot_share(array $in, int $pool): int
{
    global $db;
    $each = $in ? intdiv($pool, count($in)) : 0;
    $given = 0;
    $in = $each > 0 ? $in : [];
    usort($in, fn (array $a, array $b): int => [$a['k'] === 'gang', $a['id']] <=> [$b['k'] === 'gang', $b['id']]);     // people first, by number
    foreach ($in as $m) {
        $gang = $m['k'] === 'gang';
        $on = harrow_spend_on($gang ? 'gang' : 'rise', $m['id'], true);
        if ($on['why'] !== null) {                                    // rich enough, or somebody has come into it: theirs is lost with the rest
            continue;
        }
        $n = (int)min($each, $gang ? $on['most'] * MCC_HARROW_LOSS_EACH[1] / MCC_HARROW_GANG_DAYS[0] : $on['most'] * MCC_HARROW_LOSS_EACH[0] / MCC_HARROW_RISE_DAYS);
        if ($gang) {
            $db->exec('UPDATE `v4_resident_gangs` SET `kitty` = `kitty` + ? WHERE `gang` = ?', [$n, $m['id']]);
        } else {
            $means = resident_means($m['id'], $on['level']);
            $means['saved'] += $n;
            $means['worth'] += $n;
            resident_means_keep($means);
        }
        $given += $n;
    }
    return $given;
}

/** It is over. $how: 'won' and 'struck' (they got their way), 'peace' (he offered), 'down' (he came down by himself, which is as good as his word, or it blew over), 'nothing' (they fell apart). $p with what is known now. A transaction of its own. */
function harrow_plot_end(array $p, string $how, int $now, int $staff = 0): void
{
    global $db;
    $h = harrow(true);                                                // the residents' lock is ours, so the vault can only have grown by the last statement
    $db->transaction(function () use ($db, $h, $p, $how, $now, $staff): void {
        $strike = $p['st']['kind'] === 'strike';
        $rock = in_array($how, ['won', 'struck'], true) && rock_holder() > 0;      // there is nothing they can get at: the vault is under the mountain, and he promises nothing
        $beaten = in_array($how, ['won', 'struck'], true) && !$rock;
        $took = $beaten ? intdiv($h['vault'] * MCC_HARROW_LOSS, 100) : 0;
        $in = harrow_plot_in($p);
        $took > 0 && harrow_plot_share($in, intdiv($took * MCC_HARROW_LOSS_SHARE, 100));
        foreach (['gang', 'man'] as $kind) {
            $db->exec("UPDATE `v4_harrow_payers` SET `state` = IF(`loyal` < 35, 'hides', 'pays') WHERE `kind` = ? AND `state` = 'plots'", [$kind]);
            $how !== 'nothing' && $db->exec("UPDATE `v4_harrow_payers` SET `state` = 'pays', `loyal` = GREATEST(`loyal`, 30), `favour` = LEAST(60, `favour` + 10) WHERE `kind` = ? AND `state` = 'refuses' ORDER BY `loyal`, `id` LIMIT " . MCC_HARROW_STRIKE_MENDS, [$kind]);
        }
        $word = $how === 'peace' || ($how === 'down' && ($strike || harrow_rate($now) <= $p['st']['asks']));
        $cap = $beaten || $word ? $p['st']['asks'] : null;
        $until = $cap === null ? 0 : $now + MCC_HARROW_WORD[$beaten ? 0 : 1];
        harrow_plot_hold($p['id']);
        $db->exec('UPDATE `v4_harrow_plots` SET `slot` = NULL, `ended` = ?, `how` = ?, `took` = ?, `st` = ? WHERE `id` = ?', [$now, $rock ? 'nothing' : $how, $took, firm_pack($p['st']), $p['id']]);
        $with = ['cap' => (int)$cap, 'took' => '$' . number_format($took), 'until' => date('l j F', $until)];
        $line = harrow_plot_words('room', $rock ? 'rock' : ($how === 'down' && !$word ? 'calm' : $how), (string)$p['id'], $with);
        harrow_note($strike ? 'strike' : 'plot', $line, ['money' => $took, 'staff' => $staff]);
        if ($how !== 'nothing' && ($how !== 'down' || $strike)) {
            string_tell('refusal', harrow_plot_words('lines', $rock ? 'rock' : $how, (string)$p['id'], $with), 0);
        }
        [$less, $most] = MCC_HARROW_PLOT_AFTER[$how === 'down' && !$word ? 'calm' : $how];
        if ($db->exec('UPDATE `v4_harrow` SET `rate_was` = IF(`rate` > ?, `rate`, `rate_was`), `rate_at` = IF(`rate` > ?, ?, `rate_at`), `rate` = LEAST(`rate`, ?), `cap` = ?, `cap_until` = IF(? > 0, ?, `cap_until`), `strike` = 0, `vault` = `vault` - ?, `lost` = `lost` + ?, `heat` = GREATEST(0, LEAST(`heat` - ?, ?)) WHERE `id` = 1 AND `vault` >= ?',
            [$cap ?? 100, $cap ?? 100, $now, $cap ?? 100, $cap ?? $h['cap'], $until, $until, $took, $took, $less, $most, $took]) < 1) {
            string_no('The vault has moved.');
        }
    });
    harrow(true);
    harrow_plot(true);
}

/* ---- for his room ---- */

/** Who among them cannot be bought at any price, as is seen at a glance: seat => why. One query. harrow_spend_on() has the last word on the others. */
function harrow_plot_rich(array $p): array
{
    global $db;
    $of = array_map(fn (array $m): int => $m['id'], array_filter(harrow_plot_in($p), fn (array $m): bool => $m['k'] !== 'gang' && $m['known'] <= time()));
    $many = [MCC_HARROW_RICH[0], MCC_HARROW_RICH[0] * MCC_HARROW_RICH[1]];
    $rich = $of ? array_column($db->all("SELECT `userid`, (SELECT COUNT(*) FROM `v4_resident_means`) >= {$many[1]} AND `worth` >= (SELECT MIN(`x`.`worth`) FROM (SELECT `worth` FROM `v4_resident_means` ORDER BY `worth` DESC LIMIT {$many[0]}) AS `x`) AS `rich` FROM `v4_resident_means` WHERE `userid` IN (" . implode(', ', $of) . ')'), 'rich', 'userid') : [];
    return array_map(fn (int $id): string => isset($rich[$id]) ? 'They are rich enough already.' : 'They want nothing that money buys.', array_filter($of, fn (int $id): bool => (int)($rich[$id] ?? 1) === 1));
}

/**
 * The one that is on, as far as his ears know, or null: ['id', 'kind' => 'plot' or 'strike', 'since', 'when' => about when it comes to something, in words, 'asks' => percent, 'rate' => what they pay now, 'n' => still in it, 'first' => at first, 'needs' => fewer
 * than this and it falls apart, 'strong' => in words, 'stops' => [what would end it, a line each], 'in' => [seat => ['kind' => 'don', 'gang', 'man' or '' (not known yet), 'id' => 0 when not known, 'name', 'what', 'city', 'mood', 'temper' => in a word, 'out' => '' or a line,
 * 'word' => whether a word can still be had, 'buy' => what it would take, or 0, 'why' => why not, as far as that is seen without asking]]]. The seat is what harrow_plot_deal() wants, and never somebody's own number. Plain text.
 * $price: the one seat whose price is worked out (it costs seven queries), -1 for nobody's; left out, everybody's.
 */
function harrow_plot_shown(?int $price = null): ?array
{
    $p = harrow_plot();
    if ($p === null) {
        return null;
    }
    $now = time();
    $strike = $p['st']['kind'] === 'strike';
    $in = [];
    $rich = $strike ? [] : harrow_plot_rich($p);
    foreach ($p['st']['in'] as $seat => $m) {
        $city = city_name($m['city']);
        if ($m['known'] > $now && $m['out'] === '') {
            $in[$seat] = ['kind' => '', 'id' => 0, 'name' => "Somebody in {$city}", 'what' => 'Your ears are working on it', 'city' => $m['city'], 'mood' => '', 'temper' => '', 'out' => '', 'word' => false, 'buy' => 0, 'why' => 'Nobody can be sent to a somebody.'];
            continue;
        }
        if ($m['known'] > $now) {                                      // gone before his ears had the name, and it stays that way
            $in[$seat] = ['kind' => '', 'id' => 0, 'name' => "Somebody in {$city}", 'what' => 'You will never know', 'city' => $m['city'], 'mood' => '', 'temper' => '', 'out' => 'Out of it.', 'word' => false, 'buy' => 0, 'why' => ''];
            continue;
        }
        [$buy, $why] = $m['out'] !== '' || $strike ? [0, ''] : (isset($rich[$seat]) || ($price !== null && $price !== $seat) ? [0, $rich[$seat] ?? ''] : harrow_plot_price($m));
        $in[$seat] = ['kind' => $m['k'], 'id' => $m['id'], 'name' => $m['name'], 'what' => match ($m['k']) { 'don' => "Don of {$city}", 'gang' => "A gang in {$city}", default => "Has money put by, in {$city}" }, 'city' => $m['city'],
            'mood' => match (true) { $m['out'] !== '' => '', $m['loyal'] >= 35 => 'Not sure about it', $m['loyal'] >= 20 => 'Means it', default => 'Would do it alone' }, 'temper' => $m['out'] === '' ? $m['temper'] : '',
            'out' => $m['out'] === '' ? '' : ['word' => 'Your man had a word.', 'bought' => 'Bought.', 'thought' => 'Thought again.', 'held' => 'In a cell.'][$m['out']] ?? 'Out of it, for reasons of their own.', 'word' => $m['out'] === '' && $m['word'] === 0 && !$strike, 'buy' => $buy, 'why' => $why];
    }
    $still = harrow_plot_in($p);
    $weight = array_sum(array_map(fn (array $m): int => ['don' => 3, 'gang' => 2, 'man' => 1][$m['k']], $still));
    $n = count($still);
    $needs = harrow_plot_needs($p);
    $stops = ["Come down to {$p['st']['asks']} percent, and it is over within the hour. Either way they take it as your word, for " . intdiv(MCC_HARROW_WORD[1], 86400) . ' days.'];
    $strike || $stops[] = 'Get the heat under ' . MCC_HARROW_PLOT_CALM . '.';
    $strike || $stops[] = ($n <= $needs ? 'One more of them has to think again.' : ($n - $needs + 1) . ' more of them have to think again.');
    $strike && $stops[] = 'Sit it out. It will cost you a part of the vault, and most of what comes in until then. What is owing is paid off slowly.';
    return ['id' => $p['id'], 'kind' => $p['st']['kind'], 'since' => $p['began'], 'when' => $p['due'] <= $now ? 'Any hour now' : ['Some time in the night before ', 'On the morning of ', 'On the afternoon of ', 'On the evening of '][intdiv((int)date('G', $p['due']), 6)] . date('l', $p['due']),
        'asks' => $p['st']['asks'], 'rate' => harrow_rate(), 'n' => $n, 'first' => $p['first'], 'needs' => $needs, 'strong' => match (true) { $strike => 'It is not a handful any more', $weight >= 9 => 'They could run the city between them', $weight >= 6 => 'It could work, and they know it', $weight >= 4 => 'Enough to be a nuisance', default => 'A few people and a grudge' },
        'stops' => $stops, 'in' => $in];
}

/** What it takes to buy one of them, and why it cannot be done: [money, '']  or [0, why]. It is what he would give anybody (HarrowVault.php), and not less than a third of what they could use: they have their pride. */
function harrow_plot_price(array $m): array
{
    $kind = $m['k'] === 'gang' ? 'gang' : 'rise';
    $on = harrow_spend_on($kind, $m['id']);
    if ($on['why'] !== null) {
        return [0, $on['why']];
    }
    $n = min($on['most'], harrow_spend_room()['most'][$kind]);
    if ($n * 3 < $on['most']) {
        return [0, 'It would take more than you can put on the table today.'];
    }
    $why = harrow_spend_bar($kind, $m['id'], $n, false, $on);
    return $why === null ? [$n, ''] : [0, $why];
}

/**
 * One act. $id: the plot. $what: 'buy' (money, and they are out of it), 'word' (free, once each: it works on the nervous, and on the proud it does the opposite), 'peace' (he gives them what they ask; $who does not matter), 'name' and 'arrest' (HarrowHcci.php).
 * $who: the seat, as harrow_plot_shown() has it. Returns ['ok' => true, 'line'] or ['ok' => false, 'why'].
 */
function harrow_plot_deal(int $id, string $what, int $who, int $staff): array
{
    if (!in_array($what, ['buy', 'word', 'peace', 'name', 'arrest'], true)) {
        return ['ok' => false, 'why' => 'There is no such thing to do.'];
    }
    return string_alone(function () use ($id, $what, $who, $staff): array {
        global $db;
        try {
            harrow(true);
            $p = harrow_plot(true);
            if ($p === null || $p['id'] !== $id) {
                string_no('That is over already.');
            }
            if ($what === 'peace') {
                harrow_plot_end($p, 'peace', time(), $staff);
                function_exists('staff_log') && staff_log("Old Man Harrow: gave in, {$p['st']['asks']} percent");
                return ['ok' => true, 'line' => harrow_plot_words('room', 'peace', (string)$id, ['cap' => $p['st']['asks'], 'until' => date('l j F', harrow()['cap_until'])])];
            }
            $s = resident_settings();
            if (!$s['ready'] || $s['paused']) {
                string_no('The residents are standing still. Set them going first.');
            }
            if ($p['st']['kind'] === 'strike') {
                string_no('It is not a matter of one or two of them any more. Come down, or sit it out.');
            }
            $m = $p['st']['in'][$who] ?? null;
            if ($m === null || ($m['known'] > time() && $what !== 'name')) {
                string_no('You do not know who that is.');
            }
            if ($m['out'] !== '') {
                string_no(($m['known'] > time() ? 'That one' : $m['name']) . ' is out of it already.');
            }
            $out = match ($what) { 'buy' => harrow_plot_buy($id, $who, $m, $staff), 'name' => hcci_name($id, $who, $m, $staff), 'arrest' => hcci_arrest($id, $who, $m, $staff), default => harrow_plot_word($id, $who, $m, $staff) };
            if ($out['ok']) {                                         // enough of them may have gone home by now
                $p = harrow_plot(true);
                if (count(harrow_plot_in($p)) < harrow_plot_needs($p)) {
                    harrow_plot_end($p, 'nothing', time());
                    $out['line'] .= ' ' . harrow_plot_words('room', 'nothing', (string)$id);
                }
            }
            return $out;
        } catch (DomainException $no) {
            return ['ok' => false, 'why' => $no->getMessage()];
        } finally {
            harrow(true);
            harrow_plot(true);
        }
    }, ['ok' => false, 'why' => 'The residents are busy. Try again in a moment.']);
}

/** One seat of it under the lock, changed by $do. Whoever has gone since is not dealt with twice. */
function harrow_plot_seat(int $id, int $seat, callable $do): void
{
    $p = harrow_plot_hold($id);
    if ($p['st']['kind'] === 'strike' || ($p['st']['in'][$seat]['out'] ?? 'gone') !== '') {
        string_no('That has been seen to already.');
    }
    $p['st']['in'][$seat] = $do($p['st']['in'][$seat]);
    harrow_plot_keep($p);
}

function harrow_plot_buy(int $id, int $seat, array $m, int $staff): array
{
    [$price, $why] = harrow_plot_price($m);
    if ($price < 1) {
        string_no($why);
    }
    $out = harrow_spend($m['k'] === 'gang' ? 'gang' : 'rise', $m['id'], $price, $staff, function () use ($id, $seat, $m): void {
        harrow_plot_state([$m], false);
        harrow_plot_seat($id, $seat, fn (array $s): array => ['out' => 'bought'] + $s);
    });
    return $out['ok'] ? ['ok' => true, 'line' => harrow_plot_words('room', 'bought', "{$id}/{$seat}", ['who' => $m['name']]) . ' It was $' . number_format($price) . '.'] : $out;
}

/** Percent that a word is enough for one of them: the nervous would like nothing better, and whoever is beside themselves would like nothing less. */
function harrow_plot_ear(array $m): int
{
    return max(5, min(90, (MCC_HARROW_WORDS[$m['temper']] ?? 40) + $m['loyal'] - 25 - (resident_drive($m['boss']) > 90 ? 10 : 0)));
}

function harrow_plot_word(int $id, int $seat, array $m, int $staff): array
{
    global $db;
    if ($m['word'] > 0) {
        string_no("Somebody has had a word with {$m['name']} already. Twice would be begging.");
    }
    return $db->transaction(function () use ($id, $seat, $m, $staff): array {
        $yes = crc32("harrow/word/{$id}/{$seat}/{$m['id']}") % 100 < harrow_plot_ear($m);
        harrow_favour($m['k'] === 'gang' ? 'gang' : 'man', $m['id'], $yes ? 12 : -8);
        $yes && harrow_plot_state([$m], false);
        harrow_plot_seat($id, $seat, function (array $s) use ($yes): array {
            $s['word'] === 0 || string_no('That has been seen to already.');
            return ['word' => 1, 'out' => $yes ? 'word' : ''] + $s;
        });
        $line = harrow_plot_words('room', $yes ? 'word_yes' : 'word_no', "{$id}/{$seat}", ['who' => $m['name']]);
        harrow_note('plot', $line, harrow_plot_ref($m) + ['staff' => $staff]);
        function_exists('staff_log') && staff_log("Old Man Harrow: had a word with {$m['name']}");
        harrow_heat($yes ? -5 : 12);
        return ['ok' => true, 'line' => $line];
    });
}

/** The last few: [['id', 'kind', 'began', 'ended', 'how' => won, struck, peace, down or nothing, 'line' => what came of it, in words, 'first' => how many they were, 'took', 'asks', 'names' => [as far as he ever knew]], ...], latest first. */
function harrow_plots_past(int $n = 5): array
{
    global $db;
    $out = [];
    foreach ($db->all('SELECT * FROM `v4_harrow_plots` WHERE `ended` > 0 ORDER BY `ended` DESC, `id` DESC LIMIT ' . max(1, min(50, $n))) as $row) {
        $p = harrow_plot_unpack($row);
        $out[] = ['id' => $p['id'], 'kind' => $p['st']['kind'], 'began' => $p['began'], 'ended' => $p['ended'], 'how' => (string)$p['how'], 'line' => match ($p['how']) {
            'won' => 'They got their way.', 'struck' => 'They sat it out.', 'peace' => 'You came to terms.', 'down' => 'You came down, and it blew over.', default => 'It fell apart.' }, 'first' => $p['first'], 'took' => $p['took'], 'asks' => $p['st']['asks'],
            'names' => array_values(array_map(fn (array $m): string => $m['name'], array_filter($p['st']['in'], fn (array $m): bool => $m['known'] <= $p['ended'])))];
    }
    return $out;
}
