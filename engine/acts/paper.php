<?php
declare(strict_types=1);

/**
 * LMCodes: an act of God (engine/mods/Acts.php) as the paper has it. It is told when it breaks, once more in each stage that follows, and when it is over, with what it cost and what the city
 * makes of whoever ran it. The stories are rows of v4_tales like any other: `src` 'e', and in `ref` the number of the act and the stage (act_paper_ref()), so that each is told once. The words are
 * in engine/power/acts.php.
 *
 * Every figure is counted in the act's own tables when the story is written, and one that is nothing is not mentioned. A Don who is a player is not judged here or anywhere, somebody who went
 * looting is not named, and neither is anybody who asked not to be.
 *
 * The desk of Tales.php asks act_paper_step() first, twice an hour. In the morning's Courier it is the lead on the day it breaks and the day it is over, and has the second place on the days between.
 */
const MCC_ACT_PAPER_WAIT = 7200;                // a later stage is told when there is something to count in it: after this long, or a quarter of the stage if that is less
const MCC_ACT_PAPER_LEAD = 100;                 // the weight from which it is the lead of the Courier, whatever else there is
const MCC_ACT_PAPER_KINDS = ['act', 'act_luck', 'act_on', 'act_end'];
const MCC_ACT_PAPER_IT = ['fire' => 'the fire', 'quake' => 'the earthquake', 'storm' => 'the storm', 'heat' => 'the heatwave', 'cold' => 'the hard winter', 'harvest' => 'the bad harvest', 'gold' => 'the gold rush', 'comet' => 'the comet', 'good' => 'the good year'];

/** The number a story about an act goes by: 0 to 8 is a stage of it, and 9 that it is over. */
function act_paper_ref(array $a): int
{
    return $a['id'] * 10 + ($a['ended'] > 0 ? 9 : (int)array_search($a['stage'], array_keys(MCC_ACTS[$a['kind']]['stages']), true));
}

/* ---- the facts ---- */

/** "one block", "seven blocks", "14 blocks". */
function act_paper_many(int $n, string $one, string $many): string
{
    return ([1 => 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve'][$n] ?? number_format($n)) . ' ' . ($n === 1 ? $one : $many);
}

/** Everything that can be said about one in figures, as it is now: name => words. What there is none of is left out, and so is what there is only one of where a line would have to be put differently. Seven queries at most. */
function act_paper_facts(array $a): array
{
    global $db;
    $over = $a['ended'] > 0;
    $f = ['city' => courier_plain(city_name($a['city'])), 'it' => MCC_ACT_PAPER_IT[$a['kind']]];
    $people = fn (int $n): string => $n > 1 ? act_paper_many($n, 'resident', 'residents') : '';
    $sum = fn (int $n): string => $n > 0 ? money_formatter($n) : '';

    if (MCC_ACTS[$a['kind']]['harm']) {
        $all = $db->all('SELECT `name`, `worst`, `need`, `done`, `firms` FROM `v4_act_blocks` WHERE `act` = ? AND `worst` > 0 ORDER BY `worst` DESC, `cell`', [$a['id']]);
        if (count($all) > 1) {
            $firms = array_sum(array_column($all, 'firms'));
            $done = (int)floor(100 * array_sum(array_column($all, 'done')) / max(1, array_sum(array_column($all, 'need'))));
            $f += ['blocks' => act_paper_many(count($all), 'block', 'blocks'), 'worst' => courier_plain((string)$all[0]['name']), 'firms' => $firms > 1 ? act_paper_many($firms, 'company', 'companies') : '', 'done' => $done > 4 && $done < 100 ? (string)$done : ''];
        }
    }
    // those who live there and had to be looked after or put up, and those who came for the gold and may have stayed
    $folk = $came = array_fill(1, 6, 0);
    foreach ($db->all('SELECT `state`, `from_city` = ? AS `theirs`, COUNT(*) AS `n` FROM `v4_act_folk` WHERE `act` = ? GROUP BY `state`, `theirs`', [$a['city'], $a['id']]) as $r) {
        (int)$r['theirs'] === 1 ? $folk[(int)$r['state']] = (int)$r['n'] : $came[(int)$r['state']] = (int)$r['n'];
    }
    $f += ['hall' => $people($folk[1]), 'away' => $people($folk[2]), 'hurt' => $people($folk[3]), 'people' => $people(array_sum($folk)), 'stayed' => $people($folk[5]),
        'came' => array_sum($came) > 1 ? act_paper_many(array_sum($came), 'person', 'people') : '', 'settled' => $came[5] > 1 ? act_paper_many($came[5], 'person', 'people') : ''];

    $way = array_map('intval', array_column($db->all('SELECT `way`, SUM(`amount`) AS `sum` FROM `v4_act_money` WHERE `act` = ? GROUP BY `way`', [$a['id']]), 'sum', 'way'));
    $back = -($way['back'] ?? 0);
    $spent = -array_sum(array_filter(array_diff_key($way, ['back' => 1]), fn (int $n): bool => $n < 0));
    $f += ['in' => $sum(array_sum(array_filter($way, fn (int $n): bool => $n > 0))), 'spent' => $sum($spent), 'back' => $sum($back)];

    // a neighbour that is run by a player is thanked for what it sent, and for nothing else is it named
    $best = ['gave' => ['', 0], 'made' => ['', 0], 'none' => []];
    foreach ($db->all('SELECT `city`, `player`, `answer`, `gave`, `made`, `took` FROM `v4_act_towns` WHERE `act` = ? ORDER BY `city`', [$a['id']]) as $t) {
        $name = courier_plain(city_name((int)$t['city']));
        $best['gave'] = (int)$t['gave'] > $best['gave'][1] ? [$name, (int)$t['gave']] : $best['gave'];
        if ((int)$t['player'] === 0) {
            $best['made'] = (int)$t['made'] > $best['made'][1] ? [$name, (int)$t['made']] : $best['made'];
            $t['answer'] === 'none' && (int)$t['gave'] + (int)$t['made'] + (int)$t['took'] === 0 ? $best['none'][] = $name : null;
        }
    }
    $f += ['helper' => $best['gave'][0], 'gave' => $sum($best['gave'][1]), 'seller' => $best['made'][0], 'made' => $sum($best['made'][1]), 'shut' => $best['none'][$a['id'] % max(1, count($best['none']))] ?? ''];

    // who came to help: turns of work, and never the looting
    $hands = $db->all("SELECT `h`.`userid`, SUM(`h`.`n`) AS `n` FROM `v4_act_hands` AS `h` INNER JOIN `users` AS `u` ON `u`.`userid` = `h`.`userid` WHERE `h`.`act` = ? AND `h`.`job` <> 'loot' AND `u`.`fedjail` = 0" . staff_off_boards('u') . ' GROUP BY `h`.`userid` ORDER BY `n` DESC, `h`.`userid`', [$a['id']]);
    if ($hands) {
        $hush = courier_hush();
        $shown = array_values(array_filter($hands, fn (array $h): bool => !isset($hush[(int)$h['userid']])));
        $turns = fn (int $n): string => act_paper_many($n, 'turn of work', 'turns of work');
        $f += [count($hands) > 1 ? 'hand' : 'only' => $shown && $shown[0] === $hands[0] ? "[[p:{$hands[0]['userid']}]]" : '', 'turns' => $turns((int)$hands[0]['n'])];
        $f += count($hands) > 1 ? ['hands' => act_paper_many(count($hands), 'person', 'people'), 'all' => $turns((int)array_sum(array_column($hands, 'n')))] : [];
    }
    if ($over && $a['don'] > 0 && (string)$db->value('SELECT `user_level` FROM `users` WHERE `userid` = ? AND `fedjail` = 0', [$a['don']], '') === '0') {
        $f['don'] = "[[p:{$a['don']}]]";
    }
    return array_filter($f, fn (string $v): bool => $v !== '');
}

/** What is made of somebody with this verdict, from -10 to 10: a part of act_judge. Nobody can do very well or very badly out of a stroke of luck. */
function act_paper_judge(int $verdict, bool $good): string
{
    return match (true) {
        $good => $verdict >= 3 ? 'fair' : ($verdict > -3 ? 'even' : 'poor'),
        $verdict >= 6 => 'fine',
        $verdict >= 2 => 'fair',
        $verdict >= -1 => 'even',
        $verdict >= -5 => 'poor',
        default => 'bad',
    };
}

/* ---- the story ---- */

/** Which of the four a story is: it breaks (`act`, or `act_luck` for a good one), it goes on, or it is over. */
function act_paper_kind(array $a, bool $first): string
{
    return $a['ended'] > 0 ? 'act_end' : ($first ? (MCC_ACTS[$a['kind']]['good'] ? 'act_luck' : 'act') : 'act_on');
}

/**
 * The story as it stands: ['head', 'body', 'watch', 'pieces'] for tale_keep(). A sentence that was printed within the week is not printed again while there is another; such news is not left out for want of
 * a new sentence. $first: nothing has been told of this one yet.
 */
function act_paper_write(array $a, array $f, bool $first, Closure $r, array $used): array
{
    $bank = tale_bank('acts');
    $over = $a['ended'] > 0;
    $kind = act_paper_kind($a, $first);
    $own = $bank['act_' . $a['kind'] . '_' . ($over ? 'end' : $a['stage'])] ?? [];
    $any = $bank[$kind === 'act_on' && MCC_ACTS[$a['kind']]['good'] ? 'act_luck' : $kind];
    $mine = [];
    $say = function (array ...$lists) use ($f, $r, &$used, &$mine): ?string {
        foreach ($lists as $lines) {
            if (($got = tale_say($lines, $f, $r, $used, $mine)) !== null) {
                return $got;
            }
        }
        $none = array_fill_keys($mine, true);                                   // all of them were in the paper lately: then one of them again, but not twice in one story
        return tale_say($lists[0] ?: end($lists), $f, $r, $none, $mine);
    };
    $figures = $bank[$over ? 'act_cost' : 'act_count'];
    // whoever turned up to help is near the top of all of them
    $order = $over ? ['harm', 'folk', 'hand', 'only', 'came', 'settled', 'fund', 'firms', 'back', 'help', 'sell', 'shut', 'stayed', 'crowd']
        : (in_array($a['stage'], ['building', 'propping', 'after', 'thaw'], true) ? ['harm', 'mend', 'hand', 'only', 'folk', 'fund', 'help', 'shut', 'sell', 'away', 'firms', 'purse', 'crowd'] : ['harm', 'hurt', 'hand', 'only', 'folk', 'came', 'firms', 'away', 'fund', 'purse', 'help', 'sell', 'shut', 'crowd']);
    $most = $over ? 7 : ($first ? 3 : 4);
    $count = [];
    $had = [];
    foreach ($order as $what) {
        $skip = ($what === 'crowd' && !$over && isset($had['hand'])) || ($what === 'hand' && $over && !isset($f['hand'])) || ($what === 'sell' && isset($had['help'], $had['shut'])) || ($what === 'purse' && isset($f['spent']));
        if (count($count) < $most && !$skip && courier_fits($figures[$what], $f) && ($line = $say($figures[$what])) !== null) {
            $count[] = $line;
            $had[$what] = true;
        }
    }
    $judge = isset($f['don']) ? $say($bank['act_judge'][act_paper_judge($a['verdict'], MCC_ACTS[$a['kind']]['good'])]) : null;
    $head = $say($own['h'] ?? [], $any['h']);
    $body = array_values(array_filter([$say($own['a'] ?? [], $any['a']), $say($own['b'] ?? [], $any['b']), ...$count, $judge, $say($any['c'])]));
    return ['head' => $head, 'body' => $body, 'watch' => (string)$say($any['w']), 'pieces' => $mine];
}

/** The next one that there is something new to say about, with whether it is the first word about it: [act, first], or null. Two queries, and one when there has been nothing lately. */
function act_paper_next(int $now): ?array
{
    global $db;
    $all = array_map(act_unpack(...), $db->all('SELECT ' . MCC_ACT_COLS . ' FROM `v4_act` WHERE `ended` = 0 OR `ended` > ? ORDER BY `ended` > 0 DESC, `began` DESC LIMIT 12', [$now - MCC_TALE_BACK]));
    if (!$all) {
        return null;
    }
    $had = array_map('intval', array_column($db->all("SELECT `ref` FROM `v4_tales` WHERE `src` = 'e' AND `ref` BETWEEN ? AND ?", [min(array_column($all, 'id')) * 10, max(array_column($all, 'id')) * 10 + 9]), 'ref'));
    foreach ($all as $a) {
        $first = !array_filter($had, fn (int $ref): bool => intdiv($ref, 10) === $a['id']);
        if (in_array(act_paper_ref($a), $had, true) || !isset(MCC_ACTS[$a['kind']])) {
            continue;
        }
        if ($first || $a['ended'] > 0) {
            return [$a, $first];
        }
        [$from, $until] = act_span($a);
        if ($now >= $from + min(MCC_ACT_PAPER_WAIT, intdiv($until - $from, 4))) {
            return [$a, false];
        }
    }
    return null;
}

/** One look: at most one story. Whether there was one, and then the desk leaves the rest of its news for the next look. It does not count against the stories of the day that Tales.php allows itself. */
function act_paper_step(int $now): bool
{
    $next = act_paper_next($now);
    if ($next === null) {
        return false;
    }
    [$a, $first] = $next;
    $ref = act_paper_ref($a);
    $kind = act_paper_kind($a, $first);
    $f = act_paper_facts($a);
    $used = tale_used($now);
    $told = act_paper_write($a, $f, $first, tale_dice("e{$ref}"), $used);
    $text = implode(' ', $told['body']);
    $in = fn (string $k): int => isset($f[$k]) && str_contains($text, $f[$k]) ? (int)preg_replace('/\D/', '', $f[$k]) : 0;
    $who = $in('don');
    $hand = $in('hand') ?: $in('only');
    // whoever came to help is who a reader can follow, and after them the Don
    $s = tale_item($kind, 'e', $ref, $now, ['line' => $f['it']], ['who' => $hand ?: $who, 'them' => $hand > 0 && $hand !== $who ? $who : 0, 'city' => $a['city'], 'more' => 3 * $a['strength']]);
    return tale_keep($s, $told, $now, $used) > 0;
}

/** Earlier stories about the same act as this one, the latest first. One query. */
function act_paper_before(array $s, int $most): array
{
    return tale_list("`s`.`src` = 'e' AND `s`.`ref` >= ? AND `s`.`ref` < ?", [intdiv((int)$s['ref'], 10) * 10, (int)$s['ref']], $most);
}

/** The way from a story to where it is happening, while it is: HTML, or ''. No query. */
function act_paper_go(array $s): string
{
    $id = intdiv((int)$s['ref'], 10);
    foreach (acts_known() as $city => $on) {
        if ((int)$on['id'] === $id) {
            return "<p><a class='btn' href='disaster.php?a={$id}'>Go and see what can be done in " . e(city_name((int)$city)) . '</a></p>';
        }
    }
    return '';
}

/* ---- the morning's Courier ---- */

/** What a story about an act has with it on its way to the front page: the act, its kind and its stage, for the picture. One query, and only on a day that had such a story. */
function act_paper_mark(array $s): array
{
    $a = act_get(intdiv((int)$s['ref'], 10));
    if ($a === null) {
        return [];
    }
    $n = (int)$s['ref'] % 10;
    return ['act' => ['id' => $a['id'], 'kind' => $a['kind'], 'stage' => $n === 9 ? 'end' : (string)(array_keys(MCC_ACTS[$a['kind']]['stages'])[$n] ?? ''), 'city' => $a['city'], 'n' => $n]];
}

/**
 * The story about an act that goes on the front page, taken out of the day's: [story or null, the others]. Of one act only the latest word is printed, with the weight of the biggest: what broke
 * yesterday is news this morning although two more pieces were written about it before midnight.
 */
function act_paper_front(array $tales): array
{
    $acts = $rest = [];
    foreach ($tales as $s) {
        if (!isset($s['act'])) {
            $rest[] = $s;
            continue;
        }
        $was = $acts[$s['act']['id']] ?? null;
        $w = max($s['w'], $was['w'] ?? 0);
        $acts[$s['act']['id']] = ['w' => $w] + ($was === null || $s['act']['n'] > $was['act']['n'] ? $s : $was);
    }
    usort($acts, fn (array $a, array $b): int => [$b['w'], $b['act']['id']] <=> [$a['w'], $a['act']['id']]);
    $front = array_shift($acts);
    $plain = array_map(fn (array $s): array => ['p' => array_slice($s['p'], 0, 4)] + array_diff_key($s, ['act' => 1]), $acts);    // further down there is less room
    return [$front, [...$plain, ...$rest]];
}

/** What is drawn over it (courier_picture()): the city in the weather that it had, or whatever says it best. */
function act_paper_picture(array $act): string
{
    $city = $act['city'];
    [$phase, $sky] = ['fire' => ['night', 'furnace'], 'quake' => ['dusk', 'fog'], 'storm' => ['dusk', 'storm'], 'heat' => ['day', 'heat'], 'cold' => ['day', 'snow'], 'harvest' => ['dawn', 'cloud'], 'gold' => ['dawn', ''], 'comet' => ['night', ''], 'good' => ['day', '']][$act['kind']] ?? ['dusk', ''];
    if ($act['stage'] === 'rain') {
        [$phase, $sky] = ['day', 'rain'];
    } elseif (in_array($act['stage'], ['end', 'building', 'carts'], true)) {
        [$phase, $sky] = ['dawn', ''];
    }
    $svg = art_city($city, $phase, $sky);
    if ($act['kind'] === 'comet' && $act['stage'] !== 'end') {                  // a head and a tail, larger when it is near
        $r = $act['stage'] === 'near' ? 17 : 9;
        $svg = str_replace('</svg>', "<g transform='translate(1040 92) rotate(-22)'><path d='M0 " . -$r . 'L' . ($r * 26) . ' ' . (-$r * 2.4) . 'Q' . ($r * 20) . ' 0 ' . ($r * 24) . ' ' . ($r * 2.4) . "L0 {$r}z' fill='#FFF3CF' opacity='.6'/><circle r='" . ($r * 1.7) . "' fill='#FFF3CF' opacity='.5'/><circle r='{$r}' fill='#FFFFFF'/></g></svg>", $svg);
    }
    return $svg;
}

/** The words under it, always the same for the same story. */
function act_paper_caption(array $act): string
{
    $lines = tale_bank('acts')['act_picture']['any'];
    return strtr($lines[($act['id'] * 3 + $act['n']) % count($lines)], ['{city}' => courier_plain(city_name($act['city']))]);
}
