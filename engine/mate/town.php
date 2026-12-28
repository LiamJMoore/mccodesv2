<?php
declare(strict_types=1);

/**
 * LMCodes: what a machine of a player's own says about money, about things that have a price, and about the city. See know.php for the shape of an answer.
 */

/** Everything with a price that a machine can be asked about: key => ['name', 'price', 'page', 'where', 'kind', 'by' => other names, 'sell', 'level', 'n', 'does']. One query. */
function mate_things(): array
{
    return once('mate_things', function (): array {
        global $db;
        $out = [];
        foreach ($db->all("SELECT 'i' AS `k`, `itmid` AS `id`, `itmname` AS `name`, `itmbuyprice` AS `price`, `itmsellprice` AS `sell`, `weapon` AS `n`, `armor` AS `m`, `itmbuyable` AS `on` FROM `items`
            UNION ALL SELECT 'h', `hID`, `hNAME`, `hPRICE`, 0, `hWILL`, 0, 1 FROM `houses` WHERE `hWILL` <> " . MCC_ROCK_WILL . " UNION ALL SELECT 'e', `crID`, `crNAME`, `crCOST`, 0, `crDAYS`, 0, 1 FROM `courses`
            UNION ALL SELECT 'c', `crimeID`, `crimeNAME`, 0, 0, 0, 0, 1 FROM `crimes` UNION ALL SELECT 't', `cityid`, `cityname`, 0, 0, 0, 0, 1 FROM `cities` ORDER BY `price`, `id`") as $r) {
            if ((int)$r['on'] !== 1 || (string)$r['name'] === '') {
                continue;
            }
            if ($r['k'] === 'c' || $r['k'] === 't') {                        // crimes and cities have a name and no price
                $GLOBALS['mcc_mate_names'][$r['k']][(int)$r['id']] = (string)$r['name'];
                continue;
            }
            $t = ['name' => html_entity_decode((string)$r['name'], ENT_QUOTES, 'ISO-8859-1'), 'price' => (int)$r['price'], 'sell' => (int)$r['sell'], 'n' => (int)$r['n'], 'by' => [], 'level' => 0, 'kind' => (string)$r['k']];
            if ($r['k'] === 'i') {
                $words = explode(' ', $t['name']);
                $t += ['page' => "iteminfo.php?ID={$r['id']}", 'where' => 'a shop', 'does' => (int)$r['n'] > 0 ? 'Weapon ' . (int)$r['n'] . '.' : ((int)$r['m'] > 0 ? 'Armour ' . (int)$r['m'] . '.' : '')];
                $t['by'] = [...(preg_match('/^(bag|things?|case|box|set)$/i', (string)end($words)) ? [] : [end($words)]), ...((int)$r['n'] > 0 && !preg_match('/bat|cosh|knife|bottle|hook|bar|machete|axe|sabre|cane/i', $t['name']) ? ['gun'] : []), ...((int)$r['n'] > 0 ? ['weapon'] : []), ...((int)$r['m'] > 0 ? ['armour', 'bodyarmour'] : [])];
            } elseif ($r['k'] === 'h') {
                $t += ['page' => 'estate.php', 'where' => 'the estate agent', 'does' => 'It would let you have ' . number_format($t['n']) . ' will.'];
            } else {
                $t += ['page' => 'education.php', 'where' => 'the school', 'does' => 'It takes ' . $t['n'] . ' day' . ($t['n'] === 1 ? '' : 's') . '.'];
            }
            $out[$r['k'] . $r['id']] = $t;
        }
        foreach (MCC_VEHICLES as $k => $v) {
            $out["v:{$k}"] = ['name' => $v['name'], 'price' => $v['price'], 'sell' => 0, 'n' => 0, 'by' => ['bike' => ['bike', 'motorcycle'], 'car' => ['car', 'saloon car'], 'kestrel' => ['plane', 'aeroplane', 'airplane'], 'jet' => ['jet']][$k] ?? [], 'level' => 0, 'kind' => 'v', 'page' => 'vehicles.php', 'where' => 'the garage', 'does' => $v['line']];
        }
        foreach (MCC_FIRMS as $k => $f) {
            $out["f:{$k}"] = ['name' => $f['name'], 'price' => $f['price'], 'sell' => 0, 'n' => 0, 'by' => [], 'level' => (int)$f['level'], 'kind' => 'f', 'page' => 'business.php', 'where' => 'the company register', 'does' => $f['line']];
        }
        $out['f:' . array_key_first(MCC_FIRMS)]['by'] = ['company', 'my own company'];
        $out['island'] = ['name' => 'Private island', 'price' => MCC_ISLAND_PRICE, 'sell' => 0, 'n' => 0, 'by' => ['island'], 'level' => MCC_ISLAND_LEVEL, 'kind' => 'x', 'page' => 'island.php', 'where' => 'the booth at the docks', 'does' => 'It wants looking after every week.'];
        $out['gang'] = ['name' => 'Gang of your own', 'price' => MCC_GANG_PRICE, 'sell' => 0, 'n' => 0, 'by' => ['new gang', 'found gang'], 'level' => 0, 'kind' => 'x', 'page' => 'creategang.php', 'where' => 'the gang office', 'does' => 'After that, the expense begins.'];
        $out['ring'] = ['name' => 'Ring', 'price' => MCC_RING_PRICE, 'sell' => 0, 'n' => 0, 'by' => ['wedding ring', 'wedding'], 'level' => 0, 'kind' => 'x', 'page' => 'marriage.php', 'where' => 'the registry', 'does' => 'It comes back to you if they say no.'];
        $out['account'] = ['name' => 'Bank account', 'price' => MCC_BANKS['bankmoney']['open'], 'sell' => 0, 'n' => 0, 'by' => ['open a bank'], 'level' => 0, 'kind' => 'x', 'page' => 'bank.php', 'where' => 'the City Bank', 'does' => 'Paid once.'];
        return $out;
    });
}

/** The names of the crimes ('c') or the cities ('t'), by number. */
function mate_named(string $kind): array
{
    mate_things();
    return $GLOBALS['mcc_mate_names'][$kind] ?? [];
}

/** The city a player is in, by name. */
function mate_here(array $ir): string
{
    return mate_named('t')[(int)$ir['location']] ?? 'this city';
}

/** What a question is about: [key, thing] named in it, or the last thing talked about. A bare "house" is the next one up from theirs. */
function mate_which(array $x): ?array
{
    $all = mate_things();
    $flat = ' ' . implode(' ', $x['hear']['words']) . ' ';
    if ($x['hear']['thing'] === '' && preg_match('/ house /', $flat) && ($h = mate_house_next($x['ir'])) !== null) {
        return ['h' . $h['hID'], $all['h' . $h['hID']]];
    }
    $k = $x['hear']['thing'] !== '' ? $x['hear']['thing'] : (string)($x['ctx']['thing'] ?? '');
    return isset($all[$k]) ? [$k, $all[$k]] : null;
}

/** "the Flick Knife", "a Saloon", "Judo". */
function mate_the(array $t): string
{
    $n = e($t['name']);
    $none = preg_match('/^The /', $t['name']) === 1 || in_array($t['kind'], ['e', 'h'], true);
    return ($none ? '' : (preg_match('/^[AEIOU]/', $t['name']) ? 'an ' : 'a ')) . "<b>{$n}</b>";
}

function mate_whatthing(): array
{
    return ['say' => 'Which thing? Give me a name and I will look at the ticket: a weapon, a coat, a house, a course, something to drive, a company, an island.', 'mood' => 'thinking', 'pool' => '', 'go' => [['shops.php', 'The shops']], 'then' => ['canbuy', 'money', 'saving']];
}

function mate_a_afford(array $x): array
{
    $ir = $x['ir'];
    $have = mate_purse($ir);
    $named = $x['hear']['thing'] !== '';
    $w = $x['hear']['by'] === 'amount' && !$named ? null : mate_which($x);
    if ($w === null) {
        $n = $x['hear']['amount'];
        if ($n === null) {
            return mate_whatthing();
        }
        return ['say' => $have >= $n ? 'Yes. ' . mate_m($n) . ' would leave you ' . mate_m($have - $n) . ', counting the bank.' : 'No. You have ' . mate_m($have) . ' counting the bank, so you are ' . mate_m($n - $have) . ' short.', 'mood' => $have >= $n ? 'pleased' : 'sorry', 'pool' => $have >= $n ? 'rich' : 'poor', 'then' => ['canbuy', 'money', 'earn'], 'go' => [['bank.php', 'The bank']]];
    }
    [$k, $t] = $w;
    $p = $t['price'];
    $rest = $t['level'] > (int)$ir['level'] ? ' You would also have to be level ' . mate_n($t['level']) . ', and you are ' . (int)$ir['level'] . '.' : '';
    $a = ['keep' => ['thing' => $k], 'go' => [[$t['page'], 'Look at it']], 'why' => 'Its price is ' . money_formatter($p) . '. You have ' . money_formatter((int)$ir['money']) . ' in your pocket and ' . money_formatter($have - (int)$ir['money']) . ' in banks. I did that in my head.'];
    if ($have < $p) {
        return $a + ['say' => 'No. ' . ucfirst(mate_the($t)) . ' is ' . mate_m($p) . ', and you have ' . mate_m($have) . ' counting the bank. You are ' . mate_m($p - $have) . ' short.' . $rest, 'mood' => 'sorry', 'pool' => 'poor', 'then' => ['saving', 'earn', 'canbuy'], 'offer' => 'saving'];
    }
    $part = $have > 0 ? 100 * $p / $have : 100;
    return $a + ['say' => 'Yes. ' . ucfirst(mate_the($t)) . ' is ' . mate_m($p) . ((int)$ir['money'] < $p ? ', though some of it would have to come out of the bank' : '') . '. It would leave you ' . mate_m($have - $p) . '.' . ($part > 70 ? ' That is most of what you have. I only say.' : '') . ' ' . e($t['does']) . $rest, 'mood' => 'pleased', 'pool' => $part > 70 ? 'warn' : 'rich', 'then' => ['shop', 'canbuy', 'house']];
}

function mate_a_price(array $x): array
{
    $w = mate_which($x);
    if ($w === null) {
        return $x['hear']['place'] !== '' ? mate_a_how($x) : mate_whatthing();
    }
    [$k, $t] = $w;
    $sell = $t['sell'] > 0 ? ' A shop would give you ' . mate_m($t['sell']) . ' for one.' : '';
    $does = $t['does'] !== '' ? ' ' . e($t['does']) : '';
    $have = mate_purse($x['ir']);
    return ['say' => ucfirst(mate_the($t)) . ' is ' . mate_m($t['price']) . ' from ' . $t['where'] . '.' . $sell . $does . ($have >= $t['price'] ? ' You could pay for it now.' : ' You are ' . mate_m($t['price'] - $have) . ' short.'), 'go' => [[$t['page'], 'Look at it']], 'then' => ['afford', 'shop', 'saving'], 'keep' => ['thing' => $k], 'offer' => 'afford',
        'why' => 'It is the price on the ticket. Other players sell the same things on the market for whatever they think you will stand.'];
}

function mate_a_shop(array $x): array
{
    global $db;
    $w = mate_which($x);
    if ($w === null) {
        return $x['hear']['place'] !== '' ? mate_a_place($x) : mate_whatthing();
    }
    [$k, $t] = $w;
    if ($t['kind'] !== 'i') {
        return ['say' => ucfirst(mate_the($t)) . ' is for sale at ' . $t['where'] . ', for ' . mate_m($t['price']) . '.', 'go' => [[$t['page'], 'Take me there']], 'then' => ['afford', 'saving'], 'keep' => ['thing' => $k]];
    }
    $id = (int)substr($k, 1);
    $at = $db->all('SELECT `s`.`shopID`, `s`.`shopNAME`, `s`.`shopLOCATION`, `c`.`cityname` FROM `shopitems` AS `i` INNER JOIN `shops` AS `s` ON `s`.`shopID` = `i`.`sitemSHOP` INNER JOIN `cities` AS `c` ON `c`.`cityid` = `s`.`shopLOCATION`
        WHERE `i`.`sitemITEMID` = ? AND `c`.`cityminlevel` <= ? ORDER BY `s`.`shopLOCATION` = ? DESC, `c`.`cityminlevel`, `s`.`shopID` LIMIT 4', [$id, (int)$x['ir']['level'], (int)$x['ir']['location']]);
    $m = $db->row("SELECT COUNT(*) AS `n`, MIN(`imPRICE`) AS `low` FROM `itemmarket` WHERE `imITEM` = ? AND `imCURRENCY` = 'money'", [$id]);
    $say = $at === [] ? 'No shop you can get to sells ' . mate_the($t) . '.' : (((int)$at[0]['shopLOCATION'] === (int)$x['ir']['location'] ? 'Here in ' . e($at[0]['cityname']) . ': <b>' . e($at[0]['shopNAME']) . '</b>' : 'Not in this city. <b>' . e($at[0]['shopNAME']) . '</b> in ' . e($at[0]['cityname'])) . ', for ' . mate_m($t['price']) . '.');
    $say .= (int)$m['n'] > 0 ? ' On the market somebody has one for ' . mate_m((int)$m['low']) . '.' : '';
    return ['say' => $say, 'go' => $at !== [] && (int)$at[0]['shopLOCATION'] === (int)$x['ir']['location'] ? [["shops.php?shop={$at[0]['shopID']}", 'Go to the shop'], [$t['page'], 'Look at it']] : [['itemmarket.php', 'The market'], [$t['page'], 'Look at it']], 'then' => ['afford', 'travel', 'saving'], 'keep' => ['thing' => $k]];
}

/** What came in on the last few whole days, from the books: money a day, or 0 when there are none to go by. */
function mate_daily_gain(array $x): int
{
    global $db;
    $r = $db->all('SELECT `at`, `total` FROM `v4_worth_days` WHERE `userid` = ? AND `at` > ? ORDER BY `day`', [$x['id'], $x['now'] - 8 * 86400]);
    if (count($r) < 2) {
        return 0;
    }
    $a = $r[0];
    $b = $r[count($r) - 1];
    return (int)round(((int)$b['total'] - (int)$a['total']) / max(1, ((int)$b['at'] - (int)$a['at']) / 86400));
}

/** [name for it, sum] of what they said they are saving for, or null. */
function mate_goal(array $x): ?array
{
    foreach ($x['told'] as $t) {
        if ($t['kind'] === 'goal' && (int)$t['n'] > 0) {
            return [text_show((string)$t['said']), (int)$t['n']];
        }
    }
    return null;
}

function mate_a_saving(array $x): array
{
    $have = mate_purse($x['ir']);
    $goal = mate_goal($x);
    $w = $x['hear']['thing'] !== '' || $goal === null ? mate_which($x) : null;
    $keep = [];
    if ($w !== null) {
        [$name, $price] = [mate_the($w[1]), $w[1]['price']];
        $keep = ['thing' => $w[0]];
    } elseif ($x['hear']['amount'] !== null) {
        [$name, $price] = ['', $x['hear']['amount']];
    } elseif ($goal !== null) {
        [$name, $price] = ['<b>' . $goal[0] . '</b>', $goal[1]];
    } else {
        return ['say' => 'You have not told me what you are saving for. Say "I am saving for" and then a thing or a sum, and I will keep an eye on it.', 'pool' => '', 'mood' => 'thinking', 'then' => ['canbuy', 'house', 'money']];
    }
    $what = $name === '' ? mate_m($price) : $name . ' is ' . mate_m($price);
    if ($have >= $price) {
        return ['say' => ucfirst($what) . '. You have it already: ' . mate_m($have) . ', counting the bank.', 'mood' => 'pleased', 'pool' => 'rich', 'go' => $w !== null ? [[$w[1]['page'], 'Look at it']] : [], 'then' => ['afford', 'canbuy'], 'keep' => $keep];
    }
    $short = $price - $have;
    $gain = mate_daily_gain($x);
    $days = $gain > 0 ? (int)ceil($short / $gain) : 0;
    return ['say' => ucfirst($what) . '. You have ' . mate_m($have) . ', so ' . mate_m($short) . ' to go: ' . mate_pc($have, $price) . '% of the way. ' . ($days > 0 ? 'Your books have been going up about ' . mate_m($gain) . ' a day this week, which makes it ' . ($days > 400 ? 'longer than either of us will be here' : mate_n($days, 'day')) . '.' : 'Your books have not gone up this week that I can see, so I cannot give you a day.'),
        'go' => [['criminal.php', 'Crimes'], ['bank.php', 'The bank']], 'mood' => 'thinking', 'then' => ['earn', 'crime', 'safe'], 'keep' => $keep, 'why' => 'The price, less what you have, divided by how much your worth has gone up each day this last week. If you have a better week it will be wrong, and I shall be pleased.'];
}

function mate_a_canbuy(array $x): array
{
    $ir = $x['ir'];
    $have = mate_purse($ir);
    $best = [];
    foreach (mate_things() as $k => $t) {
        if ($t['price'] > 0 && $t['price'] <= $have && $t['level'] <= (int)$ir['level'] && !($t['kind'] === 'h' && $t['n'] <= (int)$ir['maxwill']) && $k !== 'account' && $k !== 'ring') {
            $best[$t['kind']] = [$t['price'], $k, $t];
        }
    }
    if ($best === []) {
        return ['say' => 'With ' . mate_m($have) . ', very little that would change your life. A doughnut, on a good day.', 'go' => [['shops.php', 'The shops']], 'mood' => 'sorry', 'pool' => 'poor', 'then' => ['earn', 'crime', 'job']];
    }
    $out = [];
    foreach (['h' => 'the next house up', 'i' => 'from the shops', 'v' => 'to travel in', 'f' => 'for a living', 'e' => 'at the school', 'x' => 'to show off'] as $kind => $as) {
        if (isset($best[$kind])) {
            $out[] = [ucfirst($as) . ', ' . mate_the($best[$kind][2]) . ' at ' . mate_m($best[$kind][0]) . '. ' . e($best[$kind][2]['does']), $best[$kind][2]['page'], 'Look at it', $best[$kind][1]];
        }
    }
    return ['say' => 'You have ' . mate_m($have) . ' counting the bank. The best of each you could pay for: ' . mate_lc($out[0][0]) . (isset($out[1]) ? ' ' . $out[1][0] : ''), 'go' => array_map(fn (array $o): array => [$o[1], $o[1] === 'estate.php' ? 'The house' : 'Look at it'], array_slice($out, 0, 1)), 'list' => array_map(fn (array $o): array => array_slice($o, 0, 3), array_slice($out, 2)), 'mood' => 'pleased', 'pool' => 'rich',
        'then' => ['house', 'gear', 'saving'], 'keep' => ['thing' => $out[0][3]], 'why' => 'I put your money beside every ticket in the city and kept the dearest of each sort that fits. If it were mine I would take the house. I would have to be carried in.'];
}

function mate_a_earn(array $x): array
{
    $ir = $x['ir'];
    $list = [];
    if (mate_held($ir) === null) {
        $c = mate_a_crime($x);
        $list[] = ['Crimes first. ' . $c['say'], $c['go'][0][0] ?? 'criminal.php', 'Look at it'];
    }
    $f = home_facts($ir);
    $list[] = (int)$ir['job'] > 0 ? [$f['shift'] ? 'Your job. There is a shift waiting and they pay for those.' : 'You have a job, which pays whether you like it or not.', 'job.php', 'Your job'] : ['Get a job. It is a wage every day for turning up.', 'job.php', 'Who is hiring'];
    $list[] = ['Three missions a day, each of them paid. They are the city\'s way of leaving money about.', 'missions.php', 'Your missions'];
    if ((int)$ir['level'] >= 3) {
        $list[] = ['Buy where it is cheap, fly, sell where it is dear. The trading post marks the lots by the hour.', 'trade.php', 'The trading post'];
        $list[] = ['A company of your own. The smallest is a ' . strtolower(MCC_FIRMS['stand']['name']) . ' at ' . money_formatter(MCC_FIRMS['stand']['price']) . '.', 'business.php', 'Companies'];
    }
    $list[] = ['Sell what you are not using. Your bag is not a museum.', 'inventory.php', 'Your bag'];
    return ['say' => $list[0][0] . ' ' . (isset($list[1]) ? $list[1][0] : ''), 'go' => array_map(fn (array $l): array => [$l[1], $l[2]], array_slice($list, 0, 2)), 'list' => array_slice($list, 2), 'mood' => 'thinking', 'pool' => mate_purse($ir) < 1000 ? 'poor' : 'plain', 'then' => ['crime', 'job', 'interest'], 'why' => 'There is no trick. There are only things that pay every day, and doing them every day. I am sorry. I looked for a trick too.'];
}

function mate_a_interest(array $x): array
{
    $ir = $x['ir'];
    $bal = $x['hear']['amount'] ?? max(0, (int)$ir['bankmoney']);
    $yours = $x['hear']['amount'] === null;
    if ($yours && (int)$ir['bankmoney'] < 0) {
        return ['say' => 'Nothing, because you have no account. It is ' . mate_m(MCC_BANKS['bankmoney']['open']) . ' to open one, once, and then ' . MCC_BANKS['bankmoney']['year'] . '% a year and nobody can mug it.', 'go' => [['bank.php', 'The bank']], 'then' => ['safe', 'invest', 'money']];
    }
    return ['say' => 'On ' . mate_m($bal) . ' the City Bank pays ' . MCC_BANKS['bankmoney']['year'] . '% a year: ' . mate_m(bank_interest('bankmoney', $bal)) . ' a night, ' . mate_m(bank_interest('bankmoney', $bal, 30)) . ' in thirty nights. ' . ((int)$ir['cybermoney'] >= 0 ? 'The Cyber Bank would pay ' . mate_m(bank_interest('cybermoney', $bal)) . ' a night. ' : '') . 'You do not bank for the interest. You bank because of the people outside.',
        'go' => [['bank.php', 'The bank'], ['invest.php', 'The investment bank']], 'then' => ['invest', 'safe', 'money']];
}

// ---- the city

/** The page a topic of the guide is about, and the topic: [topic, page or '']. */
function mate_topic(array $x): ?array
{
    $all = guide_topics();
    $k = $x['hear']['place'] !== '' ? $x['hear']['place'] : (string)($x['ctx']['place'] ?? '');
    if (str_starts_with($k, 'd:')) {
        $d = city_places($x['ir'])[substr($k, 2)] ?? null;
        return $d === null ? null : [$k, ['title' => $d['name'], 'text' => [], 'go' => [], 'doors' => array_filter($d['places'])]];
    }
    if (str_starts_with($k, 'p:')) {                                    // a page the guide has nothing on
        [$href, $name] = mate_place_door($k, '');
        return $href === '' ? null : [$k, ['title' => $name, 'text' => [], 'go' => []]];
    }
    return isset($all[$k]) ? [$k, $all[$k]] : null;
}

/** What the guide says of it in one line: its index first, then the first words of the topic. */
function mate_guide_line(string $key, string $named): string
{
    foreach (guide_find($named, 4) as $hit) {
        if ($hit['key'] === $key && $hit['say'] !== '') {
            return mate_dot(e($hit['say']));
        }
    }
    if (!isset(guide_topics()[$key])) {
        return 'The guide says nothing of it. The page explains itself, or it does not.';
    }
    $t = (array)(guide_topics()[$key]['text'] ?? []);
    $first = trim(strip_tags(html_entity_decode((string)(reset($t) ?: ''), ENT_QUOTES, 'ISO-8859-1')));
    return mate_dot(e(text_cut($first, 230)));
}

/** The door to a topic: [address, name on the door, where it stands or '']. Two doors can share a topic, and then the one that was named is meant. */
function mate_place_door(string $key, string $named): array
{
    $first = null;
    foreach (once('mate_doors', fn (): array => city_links($GLOBALS['ir'])) as [$href, $name, $where]) {
        if ("p:{$href}" === $key || guide_key((string)strtok($href, '?')) === $key) {
            if (strcasecmp($name, $named) === 0) {
                return [$href, $name, $where];
            }
            $first ??= [$href, $name, $where];
        }
    }
    $go = guide_topics()[$key]['go'] ?? [];
    return $first ?? [(string)array_key_first($go), (string)(reset($go) ?: ''), ''];
}

/** A whole district: what stands in it. */
function mate_district(string $key, array $d): array
{
    $list = [];
    foreach ($d['doors'] as $href => $p) {
        $list[] = ['<b>' . e($p['name']) . '</b>. ' . mate_dot(e($p['line'])), $href, 'Go there'];
    }
    return ['say' => '<b>' . e($d['title']) . '</b> has ' . mate_list(array_map(fn (array $p): string => e($p['name']), array_values($d['doors']))) . '.', 'go' => [['explore.php', 'The map']], 'list' => $list, 'then' => ['city', 'now', 'can'], 'keep' => ['place' => $key]];
}

function mate_a_place(array $x): array
{
    $t = mate_topic($x);
    if ($t === null) {
        return $x['hear']['thing'] !== '' ? mate_a_shop($x) : ['say' => 'Where is what? Give me a name off a door and I will point at it. I have no arms, so you will have to imagine that part.', 'pool' => '', 'mood' => 'thinking', 'go' => [['explore.php', 'The city']], 'then' => ['city', 'can']];
    }
    [$key, $topic] = $t;
    if (isset($topic['doors'])) {
        return mate_district($key, $topic);
    }
    $named = $x['hear']['wanted']['place']['name'] ?? $topic['title'];
    [$page, $name, $at] = mate_place_door($key, (string)$named);
    $door = $page !== '' ? [[$page, 'Take me there']] : [];
    return ['say' => ($at !== '' ? '<b>' . e($name) . '</b> is in ' . e(preg_match('/^The /', $at) ? lcfirst($at) : $at) . '. ' : '') . mate_guide_line($key, $named) . ($door !== [] ? ' The button takes you there.' : ''), 'go' => [...$door, ...(isset(guide_topics()[$key]) ? [["helptutorial.php?t={$key}", 'What the guide says']] : [])], 'then' => ['how', 'now', 'city'], 'keep' => ['place' => $key], 'offer' => 'how'];
}

/** Whether most of what one line says is in the other as well. */
function mate_alike(string $a, string $b): bool
{
    $w = fn (string $s): array => array_unique(preg_split('/[^a-z]+/', strtolower($s), -1, PREG_SPLIT_NO_EMPTY) ?: []);
    $of = $w($a);
    return $of !== [] && count(array_intersect($of, $w($b))) / count($of) > 0.55;
}

function mate_a_how(array $x): array
{
    $t = mate_topic($x);
    if ($t === null) {
        return $x['hear']['thing'] !== '' || isset($x['ctx']['thing']) ? mate_a_price($x) : ['say' => 'How does what work? Name it. I have read the whole guide. It took me a fifth of a second and I have been bored ever since.', 'pool' => '', 'mood' => 'thinking', 'go' => [['helptutorial.php', 'The guide']], 'then' => ['newbie', 'can']];
    }
    [$key, $topic] = $t;
    if (isset($topic['doors'])) {
        return mate_district($key, $topic);
    }
    $named = $x['hear']['wanted']['place']['name'] ?? $topic['title'];
    $line = mate_guide_line($key, $named);
    $rest = [];
    foreach ((array)$topic['text'] as $p) {
        $p = trim(strip_tags(html_entity_decode((string)$p, ENT_QUOTES, 'ISO-8859-1')));
        if ($p !== '') {
            $rest[] = [mate_dot(e(text_cut($p, 420))), "helptutorial.php?t={$key}", 'All of it'];
        }
    }
    [$page] = mate_place_door($key, (string)$named);
    return ['say' => '<b>' . e($topic['title']) . '</b>. ' . ($rest === [] ? $line : (mate_alike($line, $rest[0][0]) ? '' : $line . ' ') . $rest[0][0]), 'go' => [...($page !== '' ? [[$page, 'Go there']] : []), ...(isset(guide_topics()[$key]) ? [["helptutorial.php?t={$key}", 'All of it']] : [])], 'list' => array_slice($rest, 1), 'then' => ['now', 'place', 'can'], 'keep' => ['place' => $key], 'pool' => 'guide',
        'why' => 'That is out of the guide, which is written by people who have been there. I have only been on this shelf.'];
}

function mate_a_lvup(array $x): array
{
    return ['say' => 'Crimes and fights. Use your brave on crimes you can do, never let it sit full, and take the missions, because they pay for things you would do anyway. A long day teaches less and less until midnight, so two short days beat one heroic one. You are ' . mate_n(max(0, (int)level_need((int)$x['ir']['level']) - (int)$x['ir']['exp'])) . ' experience from level ' . ((int)$x['ir']['level'] + 1) . '.',
        'go' => [['criminal.php', 'Crimes'], ['helptutorial.php?t=levels', 'What the guide says']], 'pool' => 'guide', 'then' => ['crime', 'level', 'mission']];
}

function mate_a_newbie(array $x): array
{
    $list = [['Put your money in the bank, or spend it. A pocket is a shelf with a hole in it.', 'bank.php', 'The bank'], ['Put on what you buy. A knife in a bag has never won anybody anything.', 'inventory.php', 'Your bag'], ['Train the lowest of your three fighting numbers, when your will is full.', 'gym.php', 'The gym'], ['Come back tomorrow. The daily reward gets better for people who do.', 'daily.php', 'Today\'s reward']];
    return ['say' => 'You are nobody in particular in a city of thieves. Do crimes with your brave, train with your energy, and do not carry cash about. Nobody wins. Some people just have a much better view. Say "what else" and I will give you the four things nobody told me either.', 'go' => [['helptutorial.php', 'Your first hour'], ['criminal.php', 'A first crime']], 'list' => $list, 'pool' => 'guide', 'mood' => 'pleased', 'then' => ['now', 'can', 'crime']];
}

function mate_a_weather(array $x): array
{
    $c = (int)$x['ir']['location'];
    $w = weather_at($c, $x['now']);
    $u = weather_until($c, $x['now']);
    $wet = in_array($w['as'] ?? '', ['rain', 'storm', 'snow'], true);
    $rules = array_slice(array_map(fn ($r): string => trim(strip_tags(is_array($r) ? implode(' ', array_filter($r, 'is_string')) : (string)$r)), weather_rules($w)), 0, 2);
    return ['say' => '<b>' . e((string)($w['name'] ?? 'Nothing much')) . '</b> over ' . e(mate_here($x['ir'])) . ', ' . $w['temp'] . ' degrees, until about ' . ready_clock($u, $x['now']) . '.' . ($wet ? ' Take a coat. I would lend you mine, but it is riveted on.' : ''), 'go' => [['weather.php', 'The weather station']], 'then' => ['city', 'travel', 'heat'], 'why' => $rules !== [] ? mate_dot(e(implode(' ', $rules))) : ''];
}

function mate_a_clock(array $x): array
{
    $mid = ready_midnight($x['now']) > $x['now'] ? ready_midnight($x['now']) : ready_midnight($x['now']) + 86400;
    return ['say' => 'It is <b>' . date('H:i', $x['now']) . '</b> on ' . date('l j F', $x['now']) . ', by the city\'s clock. The day ends ' . mate_in($mid, $x['now']) . ', and with it today\'s missions and today\'s reward.', 'then' => ['next', 'daily', 'mission'], 'mood' => 'smug'];
}

function mate_a_don(array $x): array
{
    $h = hall_state()[(int)$x['ir']['location']] ?? null;
    if ($h === null || $h['runs'] === '') {
        return ['say' => 'Nobody. The chair at City Hall is empty, and somebody is probably measuring it.', 'go' => [['cityhall.php', 'City Hall']], 'then' => ['city', 'gang']];
    }
    return ['say' => '<b>' . e($h['runs']) . '</b> runs ' . e($h['name']) . '.' . ($h['own'] > 0 ? ' The tax is ' . mate_n($h['own']) . '%.' : ' There is no tax to speak of.') . ' You can vote. I cannot. I have written to them about it.', 'go' => [['cityhall.php', 'City Hall']], 'then' => ['city', 'travel', 'paper'], 'keep' => $h['don'] > 0 ? ['who' => $h['don']] : []];
}

function mate_a_order(array $x): array
{
    $c = power_counted();
    $say = array_filter([$c['head'] !== '' ? '<b>' . e($c['head']) . '</b> leads the government.' : 'Nobody leads a government. It is every city for itself.', $c['top_gang'] !== '' ? '<b>' . e(resident_plain($c['top_gang'])) . '</b> is the biggest gang the residents have.' : '',
        $c['top_firm'] !== '' ? '<b>' . e(resident_plain($c['top_firm'])) . '</b> is their biggest company.' : '', $c['rich'] ? '<b>' . e((string)$c['rich'][0][1]) . '</b> has the most money of them.' : '']);
    return ['say' => implode(' ', $say) . ' They all started with nothing. I find that either encouraging or a warning.', 'go' => [['power.php', 'The Pecking Order'], ['cityhall.php', 'City Hall']], 'then' => ['don', 'gang', 'npc']];
}

function mate_a_online(array $x): array
{
    global $db;
    $r = $db->row('SELECT SUM(`laston` > ?) AS `now`, SUM(`laston` > ?) AS `day` FROM `users` WHERE `user_level` <> 0' . cast_not_sql('`userid`'), [$x['now'] - 900, $x['now'] - 86400]);
    return ['say' => mate_n((int)$r['now'], 'player') . ' in the last quarter of an hour, and ' . mate_n((int)$r['day']) . ' in the last day. You are one of them. Residents of the city are not in that' . (cast_on() ? ', and nor are the twelve an AI plays' : '') . '.', 'go' => [['usersonline.php', 'Who they are'], ['chat.php', 'Talk to them']], 'then' => ['target', 'npc', 'gang']];
}

function mate_a_person(array $x): array
{
    global $db;
    $who = mate_whom($x);
    if ($who === null) {
        $n = $x['hear']['wanted']['place']['name'] ?? '';
        return $n !== '' ? mate_a_how($x) : ['say' => 'I do not know anybody by that name. Spell it as they do. Some of them are quite particular.', 'go' => [['searchname.php', 'Look for them']], 'pool' => '', 'mood' => 'thinking', 'then' => ['online', 'target']];
    }
    $id = (int)$who['userid'];
    if ($id === $x['id']) {
        return mate_a_me($x);
    }
    // what stands at the top of their profile and no more. Never where they are, when they were last about, or what they have: the profile knows who may see that
    $u = $db->row('SELECT `u`.`username`, `u`.`level`, `u`.`user_level`, `g`.`gangNAME` FROM `users` AS `u` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` WHERE `u`.`userid` = ?', [$id]);
    $res = resident_named((string)$u['username']);
    $own = $x['nosy'] ?? false ? 'What they have is theirs to tell you, and I do not look. ' : '';
    return ['say' => $own . '<b>' . e($u['username']) . '</b> is level ' . mate_n($u['level']) . ((string)$u['gangNAME'] !== '' ? ', of ' . e($u['gangNAME']) : ', in no gang') . '.' . ($res ? ' A resident of the city, which is to say, nobody is at home but the city itself.' : ((int)$u['user_level'] === 0 ? ' You will find them in the battle tent, being paid to be hit.' : '')) . ' Their profile has whatever else they let people see. Ask me "could I beat them" if that is where this is going.',
        'go' => [["viewuser.php?u={$id}", 'Their profile']], 'then' => ['beat', 'target'], 'keep' => ['who' => $id], 'offer' => 'beat', 'mood' => 'thinking'];
}

function mate_a_sell(array $x): array
{
    return ['say' => 'Two ways. Your bag will sell a thing for what a shop gives, there and then. The item market lets you name a price and wait for somebody to agree with you. The first is quick and the second is better, which is the whole of business.', 'go' => [['inventory.php', 'Your bag'], ['itemmarket.php', 'The item market']], 'pool' => 'guide', 'then' => ['bag', 'price', 'earn']];
}

function mate_a_send(array $x): array
{
    $who = mate_whom($x);
    return ['say' => 'From their profile, where the buttons for it are. Things go from your bag. Look at the name twice: what is sent is theirs, and I have never seen any of it come back.', 'go' => [$who !== null ? ['viewuser.php?u=' . (int)$who['userid'], 'Their profile'] : ['searchname.php', 'Find somebody'], ['inventory.php', 'Your bag']], 'pool' => 'guide', 'then' => ['money', 'person', 'staff'], 'keep' => $who !== null ? ['who' => (int)$who['userid']] : []];
}

/** The same whatever is so: it does not look, and says that it does not. */
function mate_a_hidden(array $x): array
{
    return ['say' => 'I would not know. I read what is yours to read and nothing else. If somebody is up to something and is any good at it, they have not left it where you or I could find it, and if they are no good at it you will hear. The same goes for whatever this city keeps to itself.', 'go' => [['events.php', 'Your events']], 'mood' => 'thinking', 'pool' => 'thinks', 'then' => ['safe', 'bounty', 'who'],
        'why' => 'If I knew and told you, somebody else\'s would tell them about you.'];
}

function mate_a_npc(array $x): array
{
    $who = mate_whom($x);
    if ($who !== null && !preg_match('/\b(they|these|everybody|others|players|people|residents)\b/', $x['hear']['flat'])) {
        $level = (int)$GLOBALS['db']->value('SELECT `user_level` FROM `users` WHERE `userid` = ?', [(int)$who['userid']]);
        $name = '<b>' . text_show((string)$who['username']) . '</b>';
        return ['say' => match (true) {
            $level === 0 => "{$name} is from the battle tent. The city runs the people in there, and they are paid to be hit.",
            resident_named((string)$who['username']) => "{$name} is a resident. The city runs them, and the profile says so.",
            cast_named((string)$who['username']) => "{$name} is one of the Twelve: characters played by Claude, an AI, by the same rules as you. The (AI) after the name is there so nobody has to wonder.",
            default => "{$name} is a player, as far as the books go: somebody real pressing the buttons. Mind your manners.",
        }, 'go' => [['viewuser.php?u=' . (int)$who['userid'], 'Their profile']], 'keep' => ['who' => (int)$who['userid']], 'then' => ['beat', 'person', 'machine']];
    }
    return ['say' => 'Some of the people here are residents: the city runs them, and their profiles say so. They work, fight and hold grudges, but no person plays them. ' . (cast_on() ? 'Twelve more have (AI) after their names, and Claude plays those. ' : '') . 'Everybody else is a person, so mind your manners. I am neither. I am an appliance.', 'go' => [['residents.php', 'Who the residents are']], 'pool' => 'guide', 'then' => ['king', 'machine', 'online']];
}

/** Whom they stand behind: their own row, and the name at the top of a profile. */
function mate_a_king(array $x): array
{
    $k = king_of((int)$x['id']);
    $c = $k['climber'] > 0 ? king_resident($k['climber']) : null;
    $left = king_left(king_today((int)$x['id']));
    return ['say' => $c === null ? 'You stand behind nobody. The Kingmakers is where that is put right: pick a resident who is going places, say the right thing about them, and wait a night. It costs no money, which is why the rich are no better at it than you are.'
        : 'You are behind <b>' . text_show((string)$c['username']) . '</b>. ' . ($k['done'] === 1 ? 'One thing' : ucfirst(mate_n($k['done'])) . ' things') . ' you did for them ' . ($k['done'] === 1 ? 'has' : 'have') . ' landed, and your word is worth ' . $k['word'] . ' of 100. ' . ($left > 0 ? 'You have not said everything you may today.' : 'You have said enough for today.'),
        'go' => [['kingmaker.php', 'The Kingmakers'], ['residents.php', 'Who the residents are']], 'pool' => 'guide', 'then' => ['don', 'npc', 'gang']];
}

function mate_a_travel(array $x): array
{
    global $db;
    $lv = (int)$x['ir']['level'];
    $can = $next = [];
    foreach ($db->all('SELECT `cityid`, `cityname`, `cityminlevel` FROM `cities` ORDER BY `cityminlevel`, `cityid`') as $c) {
        if ((int)$c['cityid'] === (int)$x['ir']['location']) {
            continue;
        }
        if ((int)$c['cityminlevel'] <= $lv) {
            $can[] = e($c['cityname']);
        } elseif ($next === []) {
            $next = $c;
        }
    }
    return ['say' => ($can === [] ? 'Nowhere yet but here.' : 'You may go to ' . mate_list(array_slice($can, -6)) . (count($can) > 6 ? ', and ' . (count($can) - 6) . ' more you have probably seen' : '') . '.') . ($next !== [] ? ' ' . e($next['cityname']) . ' lets you in at level ' . mate_n($next['cityminlevel']) . '.' : ' There is no city that would turn you away, which is a remark about cities.'), 'go' => [['monorail.php', 'Departures']], 'then' => ['level', 'car', 'weather']];
}

function mate_a_power(array $x): array
{
    if (!function_exists('grid_now')) {
        return ['say' => 'The lights are on. That is the whole of what I am told about it.', 'pool' => '', 'then' => ['weather', 'city']];
    }
    $g = grid_now($x['now']);
    $n = fn (mixed $v): string => rtrim(rtrim(number_format((float)$v, 2), '0'), '.');
    return ['say' => 'The grid is at <b>' . $n($g['hz'] ?? 50) . '</b> hertz and ought to be at 50. ' . (isset($g['demand'], $g['supply']) ? 'The city wants ' . $n($g['demand']) . ' and is getting ' . $n($g['supply']) . '. ' : '') . (isset($g['price']) ? 'Power costs ' . $n($g['price']) . '. ' : '') . (is_string($g['why'] ?? null) && $g['why'] !== '' ? mate_dot(e($g['why'])) : ''), 'then' => ['weather', 'city', 'feel'], 'mood' => 'thinking', 'why' => 'I take a personal interest in this one. I am plugged in.'];
}

function mate_a_rules(array $x): array
{
    return ['say' => 'The short of it: one account each, no cheating, no selling the game\'s money for the other kind, and be decent to people when you are not robbing them. The long of it has numbers on.', 'go' => [['gamerules.php', 'The rules']], 'pool' => 'guide', 'then' => ['staff', 'npc']];
}

function mate_a_staff(array $x): array
{
    return ['say' => 'That needs a person, and I am not one. The staff page says who they are and how to write to them. If somebody is making it miserable for you, tell them, and use your blacklist. That one is not a joke.', 'go' => [['stafflist.php', 'The staff'], ...(is_file(dirname(__DIR__, 2) . '/tickets.php') ? [['tickets.php', 'Write to them']] : []), ['blacklist.php', 'Your blacklist']], 'pool' => '', 'then' => ['rules', 'pass']];
}

function mate_a_pass(array $x): array
{
    return ['say' => 'All of that is under your preferences: password, name, picture, sound, how the page looks. Never tell anybody your password. That includes me. I would only worry about it.', 'go' => [['preferences.php', 'Preferences'], ['looks.php', 'How you look']], 'pool' => 'guide', 'then' => ['staff', 'private']];
}

function mate_a_real(array $x): array
{
    return ['say' => 'You never have to. The store sells memberships and comforts for real money, and the page says exactly what each one does. Nothing I say changes with whether you buy anything. I would not know what to do with a commission.', 'go' => [['store.php', 'The store']], 'pool' => 'guide', 'then' => ['gold', 'rules']];
}
