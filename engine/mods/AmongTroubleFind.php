<?php
declare(strict_types=1);

/**
 * LMCodes: whose trouble it is. Finds a resident of whom one of the twelve kinds is true, and says later whether it still is (engine/mods/AmongTrouble.php).
 *
 * WHO IS LOOKED AT. The people on the player's block, forty-five others of the city from a street picked by chance, and the few who are in the news: whose relation is in a cell or on the ward, who has a price
 * on their head, who has a feud on. Then those they are close to. That is some two hundred people read by key, however many live here, and what is true of them is worked out in memory. Whichever kinds
 * there are take turns, and somebody from the block goes first.
 *
 * NO PLAYER IS EVER IN ONE. The second and the third in it are residents who are here. If whoever did it was a player, there is no trouble to be had out of it.
 */
const MCC_TROUBLE_LOOK = 45;                    // people besides the block
const MCC_TROUBLE_FEW = 4;                      // of one kind that are looked at more closely
const MCC_TROUBLE_RARE = ['cell', 'ward', 'price', 'feud', 'heir'];       // seldom true of anybody, or not for long: these are tried early
const MCC_TROUBLE_LONG = 20;                    // minutes in a cell or on a ward that are worth asking anybody about

/** What $b is to $a, as a word that goes after "my". Both are rows of among_people(); 'kin' of whoever hangs from the other in the tree. */
function among_trouble_kin(array $a, array $b, array $kin): string
{
    $she = $b['gender'] === 'Female';
    return match (true) {
        $a['spouse'] === $b['userid'] => $she ? 'wife' : 'husband',
        $a['sweet'] === $b['userid'] => 'sweetheart',
        $b['parent'] === $a['userid'] => match ($kin[$b['userid']] ?? '') {
            'sibling' => $she ? 'sister' : 'brother', 'grown' => $she ? 'daughter' : 'son', 'cousin' => 'cousin', default => 'relation' },
        $a['parent'] === $b['userid'] => match ($kin[$a['userid']] ?? '') {
            'sibling' => $she ? 'sister' : 'brother', 'grown' => $she ? 'mother' : 'father', 'cousin' => 'cousin', default => 'relation' },
        $a['heir'] === $b['userid'] => 'heir',
        default => 'friend',
    };
}

/** Who has to pack a bag for this way to come true, or 0: the first or the second in it. */
function among_trouble_mover(array $t, array $way): int
{
    $do = explode(' ', $way['do'] ?? '');
    return match (true) {
        ($way['if'] ?? '') === 'omove' || in_array('join', $do, true) => $t['other'],
        ($way['if'] ?? '') === 'rmove' || array_intersect(['goes', 'away', 'sent'], $do) !== [] => $t['resident'],
        default => 0,
    };
}

/** Whether there is nothing to be done at this stage until somebody is out of a cell or a ward, or off the road. Then it is not the player who is late. */
function among_trouble_waits(array $t): bool
{
    $ways = among_trouble_words()[$t['kind']]['at'][$t['stage']]['ways'] ?? [];
    $who = array_unique(array_map(fn (array $w): int => among_trouble_mover($t, $w), array_values($ways)));
    return count($who) === 1 && $who[0] > 0 && !in_array(among_move_bar($who[0], $t['userid']), ['', 'no'], true);
}

/** Whether it is still true: '' or a word under 'gone'. $p: among_people() of everybody in it. One query at most. */
function among_trouble_true(array $t, array $p): string
{
    global $db;
    $r = $p[$t['resident']] ?? null;
    $o = $p[$t['other']] ?? null;
    $x = (int)($t['facts']['x'] ?? 0);
    if ($r === null || $r['state'] !== 1) {
        return 'self';
    }
    if ($t['other'] > 0 && ($o === null || $o['state'] !== 1)) {
        return 'left';
    }
    if ($x > 0 && ($p[$x]['state'] ?? 0) !== 1) {
        return 'third';
    }
    $both = $r['rival'] === $t['other'] || ($o !== null && $o['rival'] === $t['resident']);
    return match ($t['kind']) {
        'cell' => $o['jail'] > 0 ? '' : 'out',
        'debt', 'feud' => $both ? '' : 'settled',
        'letter' => $o['home'] === $r['home'] ? 'near' : ($o['home'] !== (int)$t['facts']['city2'] ? 'settled' : (in_array($t['facts']['rel'], ['wife', 'husband', 'sweetheart'], true) && $r['spouse'] !== $o['userid'] && $r['sweet'] !== $o['userid'] ? 'apart' : '')),
        'move' => $r['home'] === $o['home'] ? 'near' : ($o['home'] === (int)$t['facts']['city2'] ? '' : 'settled'),
        'ring' => $r['sweet'] === $o['userid'] ? '' : ($r['spouse'] === $o['userid'] ? 'wed' : 'apart'),
        'patch' => $r['spouse'] === $o['userid'] ? '' : 'apart',
        'work' => $r['firm'] === 0 ? '' : 'hired',
        'till' => $r['rival'] === $o['userid'] && $o['firm'] > 0 ? '' : 'settled',
        'heir' => $r['heir'] === $o['userid'] && life_fit($x) ? '' : 'settled',
        'price' => $db->value("SELECT 1 FROM `v3_bounties` WHERE `id` = ? AND `status` = 'open'", [$t['ref']]) !== null ? '' : 'down',
        'ward' => $o['hospital'] > 0 || $t['way'] !== '' ? '' : 'up',           // once somebody has sat there, the name has been said
        default => 'settled',
    };
}

/** Weeks later: whether what came of it has lasted, by the rows as they are now. $p: among_people(), everybody in it here. */
function among_trouble_still_so(string $what, array $t, array $p): bool
{
    global $db;
    [$r, $o, $x] = [$p[$t['resident']], $p[$t['other']] ?? null, (int)($t['facts']['x'] ?? 0)];
    return match ($what) {
        'free' => $o['jail'] === 0,
        'well' => $o['hospital'] === 0,
        'quiet' => $r['rival'] !== $o['userid'] && $o['rival'] !== $r['userid'],
        'near' => $r['home'] === $o['home'],
        'here' => $r['spouse'] === $o['userid'] || $r['sweet'] === $o['userid'] || !in_array($t['facts']['rel'], ['wife', 'husband', 'sweetheart'], true),
        'stayed' => $r['home'] === $t['city'],
        'wed' => $r['spouse'] === $o['userid'],
        'unwed' => $r['spouse'] === 0,
        'job' => $r['firm'] > 0 && match ($t['stage']) { 'nothing' => true, 'sent' => $r['firm'] === (int)$t['facts']['firm2'], default => $r['firm'] === $t['ref'] },
        'heir' => $r['heir'] === $o['userid'],
        'heir2' => $r['heir'] === $x,
        'noheir' => $r['heir'] === 0,
        'noprice' => $db->value("SELECT 1 FROM `v3_bounties` WHERE `status` = 'open' AND `target` = ? LIMIT 1", [$r['userid']]) === null,
        default => true,
    };
}

/** Offer a player a trouble. $kinds: of these only, [] any. $resident: from this one, 0 from somebody it is true of. Returns its number, or 0 when there is none to be had. */
function among_trouble_deal(int $player, array $kinds = [], int $resident = 0): int
{
    global $db;
    $now = time();
    $u = $db->row('SELECT `userid`, `level`, `location`, `jail`, `hospital`, `fedjail`, `laston` FROM `users` WHERE `userid` = ? AND `user_level` <> 0', [$player]);
    if ($u === null || (int)$u['location'] < 1 || (int)$u['jail'] + (int)$u['hospital'] + (int)$u['fedjail'] > 0) {
        return 0;
    }
    $had = $db->all('SELECT `kind`, `resident`, `other`, `state`, `ends`, `made` FROM `v4_among_trouble` WHERE `userid` = ? ORDER BY `id` DESC LIMIT 40', [$player]);
    if (count(array_filter($had, fn (array $t): bool => $t['state'] === 'offered' && (int)$t['ends'] > $now)) >= MCC_TROUBLE_OFFERS) {
        return 0;
    }
    $lately = array_filter($had, fn (array $t): bool => (int)$t['made'] > $now - MCC_TROUBLE_AGAIN);
    $not = array_flip(array_map('intval', [...array_column($lately, 'resident'), ...array_column($lately, 'other')]));
    $city = (int)$u['location'];
    $all = array_values(array_diff(array_keys(among_trouble_words()), ['*']));
    $kinds = $kinds ? array_values(array_intersect($kinds, $all)) : $all;
    $order = [];
    $last = array_flip(array_reverse(array_column(array_slice($had, 0, 5), 'kind')));       // what they have just had comes last
    foreach ($kinds as $k) {
        $order[$k] = random_int(0, 999) - (in_array($k, MCC_TROUBLE_RARE, true) ? 500 : 0) + (isset($last[$k]) ? 2000 + $last[$k] : 0);
    }
    asort($order);
    $pool = among_trouble_pool($player, $city, $resident);
    foreach (array_keys($order) as $kind) {
        $ok = array_filter($pool['mine'], fn (int $id): bool => !isset($not[$id]) || $id === $resident);
        foreach (among_trouble_find($kind, $u, $pool, $ok) as $t) {
            if ($t['other'] === $player || (isset($not[$t['other']]) && $resident === 0)) {
                continue;
            }
            $in = implode(', ', array_filter([$t['resident'], $t['other']]));
            if ($db->value("(SELECT 1 FROM `v4_among_trouble` WHERE `resident` IN ({$in}) AND `state` IN ('offered', 'open') AND `ends` > ? LIMIT 1) UNION ALL (SELECT 1 FROM `v4_among_trouble` WHERE `other` IN ({$in}) AND `state` IN ('offered', 'open') AND `ends` > ? LIMIT 1)", [$now, $now]) !== null) {
                continue;                                                // somebody else is seeing to it
            }
            $ends = $now + MCC_TROUBLE_STANDS;
            $id = $db->transaction(fn (): int => among_keep($t['resident'], $player, 'trouble', $ends) ? $db->insert('v4_among_trouble', ['userid' => $player, 'resident' => $t['resident'], 'kind' => $kind, 'city' => $city, 'other' => $t['other'], 'ref' => $t['ref'],
                'sum' => $t['sum'], 'facts' => living_pack($t['facts']), 'made' => $now, 'ends' => $ends]) : 0);
            if ($id > 0) {
                return $id;
            }
        }
    }
    return 0;
}

/** Who is looked at: ['mine' => numbers of those who might ask, those of the block first, 'all' => among_people() of them and of those they are close to, 'near' => who is on the block, 'lives' => their rows in v4_lives]. Six queries. */
function among_trouble_pool(int $player, int $city, int $resident): array
{
    global $db;
    $ids = fn (array $rows): array => array_values(array_filter(array_map('intval', array_merge([], ...array_map(array_values(...), $rows)))));
    $near = [];
    if ($resident > 0) {
        $mine = [$resident];
    } else {
        $me = among_me($player);
        $near = $me['city'] === $city ? $ids($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` WHERE ' . among_block_sql($me) . ' LIMIT 40')) : [];
        $from = random_int(0, MCC_AMONG_LOTS - 1);
        $more = $ids($db->all('SELECT `userid` FROM `v4_residents` WHERE `home` = ? AND `lot` >= ? AND `state` = 1 ORDER BY `lot` LIMIT ' . MCC_TROUBLE_LOOK, [$city, $from]));
        $more = count($more) < 10 ? [...$more, ...$ids($db->all('SELECT `userid` FROM `v4_residents` WHERE `home` = ? AND `lot` < ? AND `state` = 1 ORDER BY `lot` LIMIT ' . MCC_TROUBLE_LOOK, [$city, $from]))] : $more;
        $news = $ids($db->all("(SELECT `l`.`spouse`, `l`.`sweet`, `l`.`parent`, `l`.`heir` FROM `users` AS `u` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `u`.`jail` > ? AND `u`.`user_level` = 0 LIMIT 40)
            UNION ALL (SELECT `l`.`spouse`, `l`.`sweet`, `l`.`parent`, `l`.`heir` FROM `users` AS `u` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `u`.`userid` WHERE `u`.`hospital` > ? AND `u`.`user_level` = 0 LIMIT 40)
            UNION ALL (SELECT `b`.`target`, 0, 0, 0 FROM `v3_bounties` AS `b` INNER JOIN `v4_residents` AS `p` ON `p`.`userid` = `b`.`placer` WHERE `b`.`status` = 'open' AND `b`.`anonymous` = 0 LIMIT 20)
            UNION ALL (SELECT `a`, `b`, 0, 0 FROM `v4_resident_ties` WHERE `kind` = 'feud' ORDER BY `at` DESC LIMIT 20)", [MCC_TROUBLE_LONG, MCC_TROUBLE_LONG]));
        $mine = array_values(array_unique([...$near, ...$news, ...$more]));
    }
    $all = among_people($mine);
    // about, at home, on their feet
    $mine = array_values(array_filter($mine, fn (int $id): bool => isset($all[$id]) && $all[$id]['state'] === 1 && $all[$id]['home'] === $city && $all[$id]['location'] === $city && $all[$id]['jail'] === 0 && $all[$id]['hospital'] === 0));
    $close = [];
    foreach ($mine as $id) {
        array_push($close, $all[$id]['spouse'], $all[$id]['sweet'], $all[$id]['parent'], $all[$id]['heir'], $all[$id]['rival']);
    }
    $all += among_people(array_diff($close, array_keys($all)));
    $lives = $all ? array_column($db->all('SELECT `userid`, `kin`, `warmth`, `last`, `house`, `gone`, `spouse`, `sweet` FROM `v4_lives` WHERE `userid` IN (' . implode(', ', array_keys($all)) . ')'), null, 'userid') : [];
    $near = array_flip($near);
    $sort = array_map(fn (int $id): array => [isset($near[$id]) ? 0 : 1, random_int(0, 9999)], $mine);
    array_multisort($sort, $mine);
    return ['mine' => $mine, 'all' => $all, 'near' => $near, 'lives' => $lives];
}

/** A sum for a player of this level: no more than a kind may ask, and round. */
function among_trouble_sum(float $sum, int $level): int
{
    $most = ordinary_day($level) * MCC_TROUBLE_MOST[0] / 100;
    $sum = max(20.0, min($most, max($most * MCC_TROUBLE_MOST[1] / MCC_TROUBLE_MOST[0], $sum)));
    $step = $sum < 1000 ? 10 : ($sum < 10000 ? 50 : 100);
    return max(10, (int)(floor($sum / $step) * $step));
}

/** Those of $mine this kind is true of, as they would be written down: ['resident', 'other', 'ref', 'sum', 'facts']. A few at the most, read as they are needed. */
function among_trouble_find(string $kind, array $u, array $pool, array $mine): Generator
{
    global $db;
    [$all, $lives, $level, $city] = [$pool['all'], $pool['lives'], (int)$u['level'], (int)$u['location']];
    $kin = array_column($lives, 'kin', 'userid');
    $here = fn (int $id): ?array => $id > 0 && ($all[$id]['state'] ?? 0) === 1 ? $all[$id] : null;
    $row = function (array $r, ?array $o, int $sum, int $ref = 0, array $facts = [], ?array $x = null) use ($kin, $city): array {
        $facts += ['rn' => $r['name'], 'rg' => $r['gender'], 'city' => city_name($city)];
        $facts += $o !== null ? ['on' => $o['name'], 'og' => $o['gender'], 'rel' => among_trouble_kin($r, $o, $kin)] : [];
        $facts += $x !== null ? ['x' => $x['userid'], 'wn' => $x['name']] : [];
        return ['resident' => $r['userid'], 'other' => $o['userid'] ?? 0, 'ref' => $ref, 'sum' => $sum, 'facts' => $facts];
    };
    $family = fn (array $r): array => array_values(array_filter(array_map($here, array_unique([$r['spouse'], $r['sweet'], $r['parent'], $r['heir']]))));
    $far = function (int $not) use ($db, $level): array {                // cities a player of this level can go to, but for one
        return array_diff_key(once('among_trouble_cities', fn (): array => array_map('intval', array_column($db->all('SELECT `cityid`, `cityminlevel` FROM `cities` LIMIT 200'), 'cityminlevel', 'cityid'))), [$not => 1]);
    };
    $away = function (array $r) use ($far, $city): array {               // somewhere they could go to: the furthest line they are up to that is not this one
        $to = array_keys(array_filter($far($city), fn (int $min): bool => $min <= $r['level']));
        return $to ? ['city2' => $to[$r['userid'] % count($to)], 'there' => city_name($to[$r['userid'] % count($to)])] : [];
    };
    $n = 0;
    $open = $feuds = null;                                               // the prices there are, and the feuds, each read once and only when it is their turn
    foreach ($mine as $id) {
        if ($n >= MCC_TROUBLE_FEW) {
            return;
        }
        $r = $all[$id];
        $v = $here($r['rival']);
        switch ($kind) {
            case 'cell':
            case 'ward':
                $what = $kind === 'cell' ? 'jail' : 'hospital';
                foreach ($family($r) as $o) {
                    if ($o[$what] <= MCC_TROUBLE_LONG) {
                        continue;
                    }
                    $n++;
                    if ($kind === 'cell') {
                        yield $row($r, $o, among_trouble_sum($o['level'] * MCC_BAIL_PER_LEVEL, $level), 0, ['n' => number_format($o['jail'])]);
                        continue;
                    }
                    $by = (int)$db->value("SELECT `attacker` FROM `attacklogs` WHERE `attacked` = ? AND `result` = 'won' AND `time` > ? ORDER BY `time` DESC LIMIT 1", [$o['userid'], time() - 86400], 0);
                    $x = $by > 0 && $by !== $id ? among_people([$by])[$by] ?? null : null;         // only a resident has a row there
                    if ($x !== null && $x['state'] === 1) {
                        yield $row($r, $o, among_trouble_sum(ordinary_day($level) * 0.02, $level), $by, ['n' => number_format($o['hospital'])], $x);
                    }
                }
                break;
            case 'debt':
                $least = ordinary_day($level) * MCC_TROUBLE_MOST[1] / 100;
                $sum = among_trouble_sum(($v['money'] ?? 0) / 10, $level);
                if ($v !== null && $r['money'] < min($sum, resident_pocket($r['level']) / 2) && $v['money'] / 10 >= min($least, 2000)) {        // nobody asks for what they could pay out of their own pocket
                    $n++;
                    yield $row($r, $v, $sum, 0, ['n' => money_formatter($r['money'])] + $away($r));
                }
                break;
            case 'feud':
                if ($feuds === null) {
                    foreach ($db->all("SELECT `a`, `b`, `won_a` + `won_b` AS `n` FROM `v4_resident_ties` WHERE `kind` = 'feud' LIMIT 500") as $f) {
                        $feuds["{$f['a']} {$f['b']}"] = (int)$f['n'];
                    }
                    $feuds ??= [];
                }
                $of = $v !== null ? $feuds[min($id, $v['userid']) . ' ' . max($id, $v['userid'])] ?? 0 : 0;
                if ($of > 1) {
                    $n++;
                    yield $row($r, $v, among_trouble_sum(ordinary_day($level) * 0.03, $level), 0, ['n' => number_format($of)]);
                }
                break;
            case 'letter':
            case 'move':
                foreach ($family($r) as $o) {
                    if ($o['home'] === $city || !isset($far($city)[$o['home']]) || $far($city)[$o['home']] > ($kind === 'letter' ? $level : $r['level'])) {
                        continue;
                    }
                    $n++;
                    $facts = ['city2' => $o['home'], 'there' => city_name($o['home'])];
                    if ($kind === 'letter') {
                        $at = among_address($o['home'], $o['lot']);
                        yield $row($r, $o, 0, 0, $facts + ['what' => "{$at['no']} {$at['street']}"]);
                    } elseif (among_may_move($id, (int)$u['userid'])) {
                        yield $row($r, $o, 0, 0, $facts);
                    }
                }
                break;
            case 'ring':
                $o = $here($r['sweet']);
                if ($o !== null && $o['home'] === $city && $o['jail'] + $o['hospital'] === 0 && isset($lives[$id], $lives[$o['userid']]) && (int)$lives[$id]['warmth'] >= 2 && life_could(['gender' => $r['gender']] + $lives[$id], ['gender' => $o['gender']] + $lives[$o['userid']])) {
                    $n++;
                    yield $row($r, $o, 0, 0, ['what' => among_trouble_secret($r)]);
                }
                break;
            case 'patch':
                $o = $here($r['spouse']);
                if ($o !== null && $o['home'] === $city && isset($lives[$id])) {
                    $why = (int)$lives[$id]['warmth'] <= 0 ? 'cold' : life_quarrel($id, $o['userid']);
                    $n += (int)$lives[$id]['warmth'] <= 0 ? 0 : 1;
                    if ($why !== '') {
                        yield $row($r, $o, 0, 0, ['what' => ['war' => 'their gang and my gang, who are at war', 'feud' => 'the fights that we have had, the ones with witnesses', 'cold' => ['who left the window open', 'my hours', 'something that was said at a christening', 'money, and where it goes', 'a chair'][$id % 5]][$why]]);
                    }
                }
                break;
            case 'work':
                if ($r['firm'] === 0 && $r['gang'] === 0) {
                    $n++;
                    $f = once("among_trouble_firm_{$city}", fn (): array => among_trouble_firm($city));
                    if (!$f) {
                        return;
                    }
                    if ($db->value('SELECT 1 FROM `v4_firms` WHERE `owner` = ? LIMIT 1', [$id]) !== null) {
                        break;
                    }
                    $low = max(1, intdiv(MCC_HANDS[$f['kind']][1] * MCC_HANDS_PAY[0], 100));
                    $high = intdiv(MCC_HANDS[$f['kind']][1] * 110, 100);
                    $facts = ['what' => resident_plain($f['name']), 'lown' => $low, 'low' => money_formatter($low), 'highn' => $high, 'high' => money_formatter($high), 'trade' => strtolower(resident_words()['trades'][$r['trade']][0] ?? 'pair of hands')];
                    $to = $away($r);
                    $g = $to ? once("among_trouble_firm_{$to['city2']}", fn (): array => among_trouble_firm($to['city2'])) : [];
                    yield $row($r, null, among_trouble_sum(ordinary_day($level) * 0.015, $level), (int)$f['id'], $facts + ($g ? $to + ['firm2' => (int)$g['id'], 'far' => resident_plain($g['name']), 'farn' => MCC_HANDS[$g['kind']][1]] : []));
                }
                break;
            case 'till':
                if ($v !== null && $r['firm'] > 0 && $v['firm'] > 0 && $v['firm'] !== $r['firm'] && $v['firm_city'] === $city && $v['money'] >= 500) {
                    $n++;
                    $sum = min($v['money'] / 10, ordinary_day($v['level']) * MCC_TROUBLE_MOST[0] / 100);
                    yield $row($r, $v, max(10, (int)(floor($sum / 10) * 10)), $v['firm'], ['what' => resident_plain((string)$v['firm_name'])]);
                }
                break;
            case 'heir':
                $o = $here($r['heir']);
                if ($o !== null && $r['house'] > 0 && $o['house'] === $r['house']) {
                    $n += 2;
                    $x = (int)$db->value('SELECT `l`.`userid` FROM `v4_lives` AS `l` INNER JOIN `v4_residents` AS `q` ON `q`.`userid` = `l`.`userid` AND `q`.`state` = 1 INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `l`.`house` = ? AND `l`.`gone` = 0 AND `l`.`userid` NOT IN (?, ?, ?) AND `u`.`level` < ?
                        AND NOT EXISTS (SELECT 1 FROM `gangs` AS `g` WHERE `g`.`gangPRESIDENT` = `l`.`userid`) AND NOT EXISTS (SELECT 1 FROM `v4_lives` AS `w` WHERE `w`.`heir` = `l`.`userid`) ORDER BY `l`.`parent` = ? DESC, `u`.`level` DESC LIMIT 1', [$r['house'], $id, $o['userid'], $r['spouse'], $r['level'], $id], 0);
                    if ($x > 0) {
                        yield $row($r, $o, 0, $x, [], among_people([$x])[$x]);
                    }
                }
                break;
            case 'price':
                $open ??= array_column($db->all("SELECT `b`.* FROM `v3_bounties` AS `b` INNER JOIN `v4_residents` AS `p` ON `p`.`userid` = `b`.`placer` AND `p`.`state` = 1 WHERE `b`.`status` = 'open' AND `b`.`anonymous` = 0 AND `b`.`target` IN (" . implode(', ', $mine) . ') AND `b`.`ends` > ? ORDER BY `b`.`id`', [time() + 86400]), null, 'target');
                $b = $open[$id] ?? null;
                if ($b !== null && (int)$b['placer'] !== $id && ($o = among_people([(int)$b['placer']])[(int)$b['placer']] ?? null) !== null) {
                    $n++;
                    yield $row($r, $o, among_trouble_sum(bounty_off_price($b), $level), (int)$b['id'], ['n' => money_formatter((int)$b['amount'])] + $away($r));
                }
                break;
        }
    }
}

/** Something true of them that a sweetheart might want to know. It follows "he" or "she". */
function among_trouble_secret(array $r): string
{
    [$won, $lost] = [(int)$r['wins'], (int)$r['losses']];
    return match (true) {
        $won + $lost >= 10 => 'has been in ' . number_format($won + $lost) . ' fights, and lost ' . number_format($lost),
        $r['gang'] > 0 => 'goes out at night with ' . text_from_html((string)$r['gang_name']) . ', and it is not a choir',
        $r['firm'] === 0 => 'has no work, and says that it is only since Monday',
        default => ['hot' => 'starts things, and remembers who finished them', 'cold' => 'has never yet forgotten anything that was done to anybody', 'sly' => 'has a second name for the post', 'proud' => 'cannot take a joke, and has never taken one', 'kind' => 'gives money to anybody with a cough', 'nervy' => 'sits facing the door, and knows where the other door is'][$r['temper']] ?? 'talks in the night',
    };
}

/** A company of residents in this city with room for one more, or []. Two queries. */
function among_trouble_firm(int $city): array
{
    global $db;
    $all = $db->all("SELECT `f`.*, (SELECT COUNT(*) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `n`, (SELECT COALESCE(SUM(`h`.`wage`), 0) FROM `v4_resident_hands` AS `h` WHERE `h`.`firm` = `f`.`id`) AS `bill`, (SELECT COALESCE(SUM(`s`.`wage`), 0) FROM `v4_firm_staff` AS `s` WHERE `s`.`firm` = `f`.`id`) AS `posts`
        FROM `v4_firms` AS `f` WHERE `f`.`npc` = 1 AND `f`.`state` = 'open' AND `f`.`city` = ? AND `f`.`till` > 0 ORDER BY `f`.`id` LIMIT 150", [$city]);
    shuffle($all);
    foreach ($all as $f) {
        if (isset(MCC_FIRMS[$f['kind']], MCC_HANDS[$f['kind']]) && among_trouble_room($g = firm_unpack($f), (int)$f['n'], (int)$f['bill'], intdiv(MCC_HANDS[$f['kind']][1] * 110, 100), (int)$f['posts'])) {
            return $g;
        }
    }
    return [];
}
