<?php
declare(strict_types=1);

/**
 * The ready-made city: everything a new game needs to be worth playing on its first night. Used by the installer, by
 * Staff > Ready-made City, and by tools/dev/setup.php --world. Nothing loads this file otherwise.
 *
 * There are two ways in:
 *   world_install()  fills an empty game, all at once. If the game has a crime, an item or a second city, it refuses.
 *   world_topup()    adds to a game that has content whatever it does not have yet, kind by kind. It only inserts:
 *                    a row the game already has is never changed, whatever the data here says about it.
 *
 * The data is in the files beside this one, and in any file in more/ (see world_data()).
 */
const MCC_WORLD_EMPTY = ['crimes' => 'crimes', 'crimegroups' => 'crime groups', 'items' => 'items', 'shops' => 'shops', 'shopitems' => 'shop stock', 'jobs' => 'jobs', 'jobranks' => 'job ranks', 'courses' => 'courses',
    'challengebots' => 'challenge bots', 'orgcrimes' => 'gang crimes', 'v3_recipes' => 'crafting recipes'];

/** What a top-up can add, in the order it is written: kind => [its name, the kinds it cannot do without]. */
const MCC_WORLD_KINDS = [
    'cities' => ['Cities', []], 'houses' => ['Houses', []], 'items' => ['Items', []], 'shops' => ['Shops', ['cities', 'items']], 'recipes' => ['Crafting recipes', ['items']],
    'crimes' => ['Crimes', ['items']], 'jobs' => ['Jobs', []], 'courses' => ['Courses', []], 'gang_crimes' => ['Gang crimes', []], 'bots' => ['Challenge bots', ['cities', 'items']],
];
const MCC_WORLD_TABLES = ['cities', 'houses', 'itemtypes', 'items', 'shops', 'shopitems', 'v3_recipes', 'v3_recipe_parts', 'crimegroups', 'crimes', 'jobs', 'jobranks', 'courses', 'orgcrimes', 'users', 'userstats', 'challengebots',
    'settings', 'papercontent', 'forum_forums', 'stafflog'];

/**
 * The whole data set: the files beside this one, then every more/*.php in order of name. A file in more/ returns the
 * same keys as the others, any of them left out. Lists are added to; crimes join the group of the same name; a shop
 * named again in the same city gets the extra stock. Anything else named twice is a mistake in the data, and throws.
 */
function world_data(): array
{
    static $all = null;
    if ($all !== null) {
        return $all;
    }
    $files = [require __DIR__ . '/places.php', require __DIR__ . '/items.php', ['crimes' => require __DIR__ . '/crimes.php'], require __DIR__ . '/people.php'];
    foreach (glob(__DIR__ . '/more/*.php') ?: [] as $file) {
        $files[] = require $file;
    }
    return $all = world_merge($files);
}

/** The files as one set, checked: no name twice, and nothing that points at something missing. */
function world_merge(array $files): array
{
    $w = array_fill_keys(['cities', 'houses', 'shops', 'jobs', 'courses', 'types', 'items', 'recipes', 'crimes', 'bots', 'gang_crimes', 'forums'], []) + ['news' => ''];
    foreach ($files as $file) {
        foreach ($file as $what => $rows) {
            if (!isset($w[$what])) {
                throw new RuntimeException("World data: there is no kind called {$what}.");
            }
            if ($what === 'news') {
                $w['news'] = $w['news'] ?: $rows;
            } elseif ($what === 'crimes') {
                foreach ($rows as $group => $crimes) {
                    $w['crimes'][$group] = array_merge($w['crimes'][$group] ?? [], $crimes);
                }
            } elseif (in_array($what, ['cities', 'types', 'items'], true)) {
                foreach ($rows as $key => $row) {
                    if (isset($w[$what][$key]) && ($what !== 'types' || $w[$what][$key] !== $row)) {
                        throw new RuntimeException("World data: {$what} has {$key} twice.");
                    }
                    $w[$what][$key] = $row;
                }
            } else {
                $w[$what] = array_merge($w[$what], $rows);
            }
        }
    }
    $shops = [];
    foreach ($w['shops'] as $shop) {
        $at = $shop[0] . '/' . world_name($shop[1]);
        if (isset($shops[$at])) {
            $shops[$at][3] = array_merge($shops[$at][3], $shop[3]);
        } else {
            $shops[$at] = $shop;
        }
        $shops[$at][3] = array_values(array_unique($shops[$at][3]));
    }
    $w['shops'] = array_values($shops);
    // names
    foreach (['types' => $w['types'], 'items' => array_column($w['items'], 1), 'cities' => array_column($w['cities'], 0), 'houses' => array_column($w['houses'], 0), 'house wills' => array_column($w['houses'], 2), 'crimes' => array_column(array_merge(...array_values($w['crimes'])), 0),
        'jobs' => array_column($w['jobs'], 0), 'courses' => array_column($w['courses'], 0), 'recipes' => array_column($w['recipes'], 0), 'bots' => array_column($w['bots'], 0), 'gang crimes' => array_column($w['gang_crimes'], 0)] as $what => $names) {
        foreach (array_count_values(array_map(fn ($n) => world_name((string)$n), $names)) as $name => $times) {
            if ($times > 1) {
                throw new RuntimeException("World data: {$what} has \"{$name}\" twice.");
            }
        }
    }
    // things that point at things
    $need = function (string $where, mixed $key, string $what) use ($w): void {
        if (!isset($w[$what][$key])) {
            throw new RuntimeException("World data: {$where} names {$key}, which is not in {$what}.");
        }
    };
    foreach ($w['items'] as $key => $i) {
        $need($key, $i[0], 'types');
    }
    foreach ($w['shops'] as $s) {
        $need($s[1], $s[0], 'cities');
        array_map(fn ($key) => $need($s[1], $key, 'items'), $s[3]);
    }
    foreach ($w['recipes'] as $r) {
        array_map(fn ($key) => $need($r[0], $key, 'items'), [$r[1], ...array_keys($r[5])]);
    }
    foreach (array_merge(...array_values($w['crimes'])) as $c) {
        isset($c[10]['item']) && $need($c[0], $c[10]['item'], 'items');
    }
    foreach ($w['bots'] as $b) {
        $need($b[0], $b[1], 'cities');
        array_map(fn ($key) => $need($b[0], $key, 'items'), array_filter([$b[6], $b[7]]));
    }
    return $w;
}

/** A name as it is compared: capitals, spaces round it and the way v2 stored quotes make no difference. */
function world_name(string $name): string
{
    return strtolower(trim(html_entity_decode($name, ENT_QUOTES, 'ISO-8859-1')));
}

/** What would be added, for showing before it is: ['cities' => 6, ...]. */
function world_size(): array
{
    $w = world_data();
    return ['cities' => count($w['cities']), 'crimes' => array_sum(array_map('count', $w['crimes'])), 'crime groups' => count($w['crimes']), 'items' => count($w['items']), 'shops' => count($w['shops']),
        'houses' => count($w['houses']), 'jobs' => count($w['jobs']), 'job ranks' => array_sum(array_map(fn ($j) => count($j[3]), $w['jobs'])), 'courses' => count($w['courses']), 'challenge bots' => count($w['bots']),
        'crafting recipes' => count($w['recipes']), 'gang crimes' => count($w['gang_crimes'])];
}

/** Why the city cannot be put into this game, or null if it can. */
function world_blocked(): ?string
{
    global $db;
    foreach (MCC_WORLD_EMPTY as $table => $words) {
        if ((int)$db->value("SELECT COUNT(*) FROM `{$table}`") > 0) {
            return "This game already has {$words}.";
        }
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `cities` WHERE `cityid` <> 1') > 0) {
        return 'This game already has cities of its own.';
    }
    if ((int)$db->value('SELECT COUNT(*) FROM `houses` WHERE `hWILL` <> 100') > 0) {
        return 'This game already has houses of its own.';
    }
    return null;
}

/** The success formula for a crime, as staff would type it. $chance is what a player gets on the level that first gives them $brave. */
function world_formula(int $brave, int $chance): string
{
    $level = max(1, (int)ceil(($brave - 3) / 2));
    $base = (int)round($chance - 1.2 * $level - 3);         // 3 stands for the will an ordinary player has left
    return "min(95, {$base} + LEVEL*1.2 + min(CRIMEXP/" . $brave * 12 . ', 12) + min(WILL/20, 8))';
}

/** One item effect in the form itemuse.php reads. */
function world_effect(string $stat, int|string $much): string
{
    $percent = is_string($much);
    $n = (int)$much;
    return serialize(['stat' => $stat, 'dir' => $n < 0 ? 'neg' : 'pos', 'inc_type' => $percent ? 'percent' : 'figure', 'inc_amount' => abs($n)]);
}

/** Everything from the data that is not in this game goes in by these two doors; both hold the same lock. */
function world_locked(callable $do): array|string
{
    global $db;
    schema_upgrade();               // the workshop's tables belong to the engine, and a brand new game does not have them yet
    if ((int)$db->value("SELECT GET_LOCK(CONCAT('mcc_world', '_', LEFT(MD5(DATABASE()), 16)), 20)") !== 1) {
        return 'Somebody else is doing this at the moment.';
    }
    try {
        // all or nothing needs tables that can take a change back; an old game may still have some that cannot
        foreach ($db->all("SELECT `TABLE_NAME` AS `t` FROM `information_schema`.`TABLES` WHERE `TABLE_SCHEMA` = DATABASE() AND `ENGINE` <> 'InnoDB' AND `TABLE_NAME` IN ('" . implode("','", MCC_WORLD_TABLES) . "')") as $r) {
            $db->run("ALTER TABLE `{$r['t']}` ENGINE=InnoDB");
        }
        return $do();
    } finally {
        $db->value("SELECT RELEASE_LOCK(CONCAT('mcc_world', '_', LEFT(MD5(DATABASE()), 16)))");
    }
}

/**
 * Fill an empty game. Returns what was added (as world_size() lists it), or a string saying why nothing was.
 * One transaction: a game gets all of it or none of it. Two requests at once wait for each other, and the second is refused.
 */
function world_install(): array|string
{
    global $db;
    return world_locked(function () use ($db): array|string {
        $why = world_blocked();
        if ($why !== null) {
            return $why;
        }
        $w = world_data();
        $db->transaction(function () use ($db, $w) {
            world_dress($w);
            world_write($w, array_keys(MCC_WORLD_KINDS));
            $potion = $db->value('SELECT `itmid` FROM `items` WHERE `itmname` = ?', [$w['items']['willpower'][1]]);
            $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'willp_item' AND `conf_value` = '0'", [(string)$potion]);
        });
        return world_size();
    });
}

/**
 * Add to a game whatever it has not got, of the kinds asked for and the kinds those need. Returns kind => how many
 * were added (nothing for a kind that was complete), or a string saying why nothing was. Safe to run again: the
 * second time finds it all there.
 */
function world_topup(array $kinds): array|string
{
    global $db;
    $kinds = world_kinds($kinds);
    if (!$kinds) {
        return 'Nothing was ticked.';
    }
    return world_locked(function () use ($db, $kinds): array {
        $made = [];
        $db->transaction(function () use ($kinds, &$made) {
            $made = world_write(world_data(), $kinds);
        });
        return $made;
    });
}

/** The kinds asked for, with the ones they need, in writing order. Words that are not kinds are dropped. */
function world_kinds(array $asked): array
{
    $want = [];
    foreach (MCC_WORLD_KINDS as $kind => [, $needs]) {
        if (in_array($kind, $asked, true)) {
            $want = array_merge($want, [$kind], $needs);
        }
    }
    return array_values(array_intersect(array_keys(MCC_WORLD_KINDS), $want));
}

/**
 * Which of the data is in the game already: kind => [key in the data => id in the game]. Matched by name; a house
 * also by its will, since no two may share one, and a shop by its city as well. 'stock' lists what the matched shops sell.
 *
 * An item the game has already may be priced quite differently from the one in the data, and what is balanced here
 * could then be a way to make money there. 'held' lists what is left out for that reason: recipes that would sell for
 * more than their parts cost, shop stock that cannot be bought or sells back at a profit, and rewards worth more than
 * the crime itself.
 */
function world_match(array $w): array
{
    global $db;
    $have = [];
    $names = function (string $sql, array $params = []) use ($db): array {
        $out = [];
        foreach ($db->all($sql, $params) as $r) {
            $out[world_name((string)$r['n'])] ??= (int)$r['id'];
        }
        return $out;
    };
    $find = function (string $kind, array $wanted, array $there) use (&$have): void {
        $have[$kind] = [];
        foreach ($wanted as $key => $name) {
            if (isset($there[world_name($name)])) {
                $have[$kind][$key] = $there[world_name($name)];
            }
        }
    };
    $find('cities', array_map(fn ($r) => $r[0], $w['cities']), $names('SELECT `cityid` AS `id`, `cityname` AS `n` FROM `cities` ORDER BY `cityid`'));
    $find('houses', array_map(fn ($r) => $r[0], $w['houses']), $names('SELECT `hID` AS `id`, `hNAME` AS `n` FROM `houses` ORDER BY `hID`'));
    $wills = array_column($db->all('SELECT `hID`, `hWILL` FROM `houses`'), 'hID', 'hWILL');
    foreach ($w['houses'] as $key => $r) {
        if (isset($wills[$r[2]])) {
            $have['houses'][$key] ??= (int)$wills[$r[2]];
        }
    }
    $find('types', $w['types'], $names('SELECT `itmtypeid` AS `id`, `itmtypename` AS `n` FROM `itemtypes` ORDER BY `itmtypeid`'));
    $find('items', array_map(fn ($r) => $r[1], $w['items']), $names('SELECT `itmid` AS `id`, `itmname` AS `n` FROM `items` ORDER BY `itmid`'));
    $find('recipes', array_column($w['recipes'], 0), $names('SELECT `id`, `name` AS `n` FROM `v3_recipes` ORDER BY `id`'));
    $find('groups', array_combine(array_keys($w['crimes']), array_keys($w['crimes'])), $names('SELECT `cgID` AS `id`, `cgNAME` AS `n` FROM `crimegroups` ORDER BY `cgID`'));
    $crimes = array_column(array_merge(...array_values($w['crimes'])), 0);
    $find('crimes', array_combine($crimes, $crimes), $names('SELECT `crimeID` AS `id`, `crimeNAME` AS `n` FROM `crimes` ORDER BY `crimeID`'));
    $find('jobs', array_column($w['jobs'], 0), $names('SELECT `jID` AS `id`, `jNAME` AS `n` FROM `jobs` ORDER BY `jID`'));
    $find('courses', array_column($w['courses'], 0), $names('SELECT `crID` AS `id`, `crNAME` AS `n` FROM `courses` ORDER BY `crID`'));
    $find('gang_crimes', array_column($w['gang_crimes'], 0), $names('SELECT `ocID` AS `id`, `ocNAME` AS `n` FROM `orgcrimes` ORDER BY `ocID`'));
    // a bot shares its table with the players: if a player has the name already, the bot stays away
    $bots = array_column($w['bots'], 0);
    $find('bots', $bots, $bots ? $names('SELECT `userid` AS `id`, `username` AS `n` FROM `users` WHERE TRIM(`username`) IN (' . implode(',', array_fill(0, count($bots), '?')) . ') ORDER BY `userid`', $bots) : []);
    $shops = [];
    foreach ($db->all('SELECT `shopID`, `shopLOCATION`, `shopNAME` FROM `shops` ORDER BY `shopID`') as $r) {
        $shops[$r['shopLOCATION'] . '/' . world_name((string)$r['shopNAME'])] ??= (int)$r['shopID'];
    }
    $have['shops'] = [];
    foreach ($w['shops'] as $key => $r) {
        $at = ($have['cities'][$r[0]] ?? '-') . '/' . world_name($r[1]);
        if (isset($shops[$at])) {
            $have['shops'][$key] = $shops[$at];
        }
    }
    $have['stock'] = [];
    foreach ($have['shops'] ? $db->all('SELECT `sitemSHOP`, `sitemITEMID` FROM `shopitems` WHERE `sitemSHOP` IN (' . implode(',', $have['shops']) . ')') : [] as $r) {
        $have['stock'][$r['sitemSHOP'] . '/' . $r['sitemITEMID']] = true;
    }
    $cost = array_map(fn ($i) => $i[2] ?: $i[3], $w['items']);          // what is in no shop is worth what it would have sold for
    $sell = array_map(fn ($i) => $i[3], $w['items']);
    $odd = $unsold = [];
    $game = $have['items'] ? array_column($db->all('SELECT `itmid`, `itmbuyprice` AS `buy`, `itmsellprice` AS `sell`, `itmbuyable` AS `can` FROM `items` WHERE `itmid` IN (' . implode(',', $have['items']) . ')'), null, 'itmid') : [];
    foreach ($have['items'] as $key => $id) {
        $g = $game[$id];
        $shop = (int)$g['can'] === 1 && (int)$g['buy'] > 0;
        $odd[$key] = (int)$g['buy'] !== $w['items'][$key][2] || (int)$g['sell'] !== $sell[$key];
        $unsold[$key] = !$shop || (int)$g['sell'] >= (int)$g['buy'];
        $cost[$key] = $shop ? (int)$g['buy'] : (int)$g['sell'];
        $sell[$key] = (int)$g['sell'];
    }
    $have['held'] = ['recipes' => [], 'stock' => array_filter($unsold), 'crimes' => []];
    foreach (array_diff_key($w['recipes'], $have['recipes']) as $key => [, $makes, $qty, , $fee, $needs]) {
        $spent = $fee + array_sum(array_map(fn ($part, $n) => $cost[$part] * $n, array_keys($needs), $needs));
        if (array_filter(array_intersect_key($odd, $needs + [$makes => 1])) && $sell[$makes] * $qty >= $spent) {
            $have['held']['recipes'][$key] = true;
        }
    }
    foreach (array_merge(...array_values($w['crimes'])) as $c) {
        $item = $c[10]['item'] ?? '';
        if (!isset($have['crimes'][$c[0]]) && !empty($odd[$item]) && $sell[$item] > max($c[2], $w['items'][$item][3])) {
            $have['held']['crimes'][$c[0]] = true;
        }
    }
    return $have;
}

/** What a top-up would do, kind by kind, for showing first: kind => ['add' => names, 'skip' => names, 'held' => names]. */
function world_plan(): array
{
    $w = world_data();
    $have = world_match($w);
    $names = ['cities' => array_map(fn ($r) => $r[0], $w['cities']), 'houses' => array_column($w['houses'], 0), 'items' => array_map(fn ($r) => $r[1], $w['items']), 'shops' => array_map(fn ($r) => $r[1] . ', ' . $w['cities'][$r[0]][0], $w['shops']),
        'recipes' => array_column($w['recipes'], 0), 'jobs' => array_column($w['jobs'], 0), 'courses' => array_column($w['courses'], 0), 'gang_crimes' => array_column($w['gang_crimes'], 0), 'bots' => array_column($w['bots'], 0)];
    $crimes = array_column(array_merge(...array_values($w['crimes'])), 0);
    $names['crimes'] = array_combine($crimes, $crimes);
    $plan = [];
    foreach (array_keys(MCC_WORLD_KINDS) as $kind) {
        $plan[$kind] = ['add' => array_values(array_diff_key($names[$kind], $have[$kind])), 'skip' => array_values(array_intersect_key($names[$kind], $have[$kind])), 'held' => []];
    }
    $plan['recipes']['held'] = array_values(array_intersect_key($names['recipes'], $have['held']['recipes']));
    $plan['recipes']['add'] = array_values(array_diff($plan['recipes']['add'], $plan['recipes']['held']));
    $plan['crimes']['held'] = array_map(fn ($c) => $c . ' (the crime is added, without its item)', array_keys($have['held']['crimes']));
    foreach ($w['shops'] as $shop) {
        foreach (array_intersect_key(array_flip($shop[3]), $have['held']['stock']) as $item => $_) {
            $plan['shops']['held'][] = $w['items'][$item][1] . ' at ' . $shop[1];
        }
    }
    // a shop the game has already can still be short of something to sell
    foreach ($have['shops'] as $key => $shop) {
        $new = array_filter($w['shops'][$key][3], fn ($i) => !isset($have['held']['stock'][$i]) && !(isset($have['items'][$i]) && isset($have['stock']["{$shop}/{$have['items'][$i]}"])));
        if ($new) {
            $plan['shops']['add'][] = 'More stock for ' . $w['shops'][$key][1] . ': ' . implode(', ', array_map(fn ($i) => $w['items'][$i][1], $new));
        }
    }
    return $plan;
}

/** What only an empty game gets: names for the city and the house every game comes with, a newspaper and forums. */
function world_dress(array $w): void
{
    global $db;
    $db->exec("UPDATE `cities` SET `cityname` = ?, `citydesc` = ? WHERE `cityid` = 1 AND `cityname` = 'Default City'", [$w['cities'][1][0], $w['cities'][1][2]]);
    $db->exec("UPDATE `houses` SET `hNAME` = ? WHERE `hWILL` = 100 AND `hNAME` = 'Default House'", [$w['houses'][0][0]]);
    $db->exec("UPDATE `papercontent` SET `content` = ? WHERE `content` LIKE 'Here you can put game news%'", [$w['news']]);
    if ((int)$db->value('SELECT COUNT(*) FROM `forum_forums`') === 0) {
        foreach ($w['forums'] as [$name, $desc]) {
            $db->insert('forum_forums', ['ff_name' => $name, 'ff_desc' => $desc, 'ff_lp_poster_name' => '', 'ff_auth' => 'public']);
        }
    }
}

/** The writing itself: inserts what world_match() did not find, and nothing else. Called inside a transaction. Returns kind => how many. */
function world_write(array $w, array $kinds): array
{
    global $db;
    $have = world_match($w);
    $do = array_flip($kinds);
    $made = [];
    $new = function (string $kind) use ($w, $do, &$have): array {
        return isset($do[$kind]) ? array_diff_key($w[$kind], $have[$kind]) : [];
    };
    $count = function (string $kind) use (&$made): void {
        $made[$kind] = ($made[$kind] ?? 0) + 1;
    };
    foreach ($new('cities') as $key => [$name, $level, $desc]) {
        $row = ['cityname' => $name, 'citydesc' => $desc, 'cityminlevel' => $level];
        if ($db->value('SELECT 1 FROM `cities` WHERE `cityid` = ?', [$key]) === null) {
            $row['cityid'] = $key;          // its own number if that is free: two pages look for city 5
        }
        $have['cities'][$key] = $db->insert('cities', $row) ?: $key;
        $count('cities');
    }
    foreach ($new('houses') as [$name, $price, $will]) {
        $db->insert('houses', ['hNAME' => $name, 'hPRICE' => $price, 'hWILL' => $will]);
        $count('houses');
    }
    foreach ($new('items') as $key => [$kind, $name, $buy, $sell, $desc, $more]) {
        $have['types'][$kind] ??= $db->insert('itemtypes', ['itmtypename' => $w['types'][$kind]]);
        $row = ['itmtype' => $have['types'][$kind], 'itmname' => $name, 'itmdesc' => $desc, 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => $buy > 0 ? 1 : 0, 'weapon' => $more['weapon'] ?? 0, 'armor' => $more['armor'] ?? 0];
        for ($i = 1; $i <= 3; $i++) {
            $does = $more['does'][$i - 1] ?? null;
            $row["effect{$i}_on"] = $does === null ? 0 : 1;
            $row["effect{$i}"] = $does === null ? '' : world_effect(...$does);
        }
        $have['items'][$key] = $db->insert('items', $row);
        $count('items');
    }
    foreach (isset($do['shops']) ? $w['shops'] : [] as $key => [$city, $name, $desc, $stock]) {
        if (!isset($have['shops'][$key])) {
            $have['shops'][$key] = $db->insert('shops', ['shopLOCATION' => $have['cities'][$city], 'shopNAME' => $name, 'shopDESCRIPTION' => $desc]);
            $count('shops');
        }
        foreach ($stock as $thing) {
            if (!isset($have['held']['stock'][$thing]) && !isset($have['stock']["{$have['shops'][$key]}/{$have['items'][$thing]}"])) {
                $db->insert('shopitems', ['sitemSHOP' => $have['shops'][$key], 'sitemITEMID' => $have['items'][$thing]]);
                $count('stock');
            }
        }
    }
    foreach (array_diff_key($new('recipes'), $have['held']['recipes']) as [$name, $makes, $qty, $level, $fee, $needs]) {
        $recipe = $db->insert('v3_recipes', ['name' => $name, 'result_item' => $have['items'][$makes], 'result_qty' => $qty, 'min_level' => $level, 'cost' => $fee, 'enabled' => 1]);
        foreach ($needs as $key => $n) {
            $db->insert('v3_recipe_parts', ['recipe' => $recipe, 'item' => $have['items'][$key], 'qty' => $n]);
        }
        $count('recipes');
    }
    $order = (int)$db->value('SELECT COALESCE(MAX(`cgORDER`), 0) FROM `crimegroups`');
    foreach (isset($do['crimes']) ? $w['crimes'] : [] as $group => $crimes) {
        foreach ($crimes as $c) {
            [$name, $brave, $cash, $chance, $jail, $reason, $start, $works, $fails, $caught] = $c;
            if (isset($have['crimes'][$name])) {
                continue;
            }
            $more = $c[10] ?? [];
            $have['groups'][$group] ??= $db->insert('crimegroups', ['cgNAME' => $group, 'cgORDER' => ++$order]);
            $db->insert('crimes', ['crimeNAME' => $name, 'crimeBRAVE' => $brave, 'crimePERCFORM' => world_formula($brave, $chance), 'crimeSUCCESSMUNY' => $cash, 'crimeSUCCESSCRYS' => $more['crystals'] ?? 0,
                'crimeSUCCESSITEM' => isset($more['item']) && !isset($have['held']['crimes'][$name]) ? $have['items'][$more['item']] : 0, 'crimeGROUP' => $have['groups'][$group], 'crimeITEXT' => $start, 'crimeSTEXT' => $works, 'crimeFTEXT' => $fails, 'crimeJTEXT' => $caught,
                'crimeJAILTIME' => $jail, 'crimeJREASON' => $reason, 'crimeXP' => $brave]);
            $count('crimes');
        }
    }
    foreach ($new('jobs') as [$name, $owner, $desc, $ranks]) {
        $job = $db->insert('jobs', ['jNAME' => $name, 'jDESC' => $desc, 'jOWNER' => $owner]);
        foreach ($ranks as $i => [$title, $pay, $iq, $labour, $strength, $need_iq, $need_labour, $need_strength]) {
            $rank = $db->insert('jobranks', ['jrNAME' => $title, 'jrJOB' => $job, 'jrPAY' => $pay, 'jrIQG' => $iq, 'jrLABOURG' => $labour, 'jrSTRG' => $strength, 'jrIQN' => $need_iq, 'jrLABOURN' => $need_labour, 'jrSTRN' => $need_strength]);
            if ($i === 0) {
                $db->exec('UPDATE `jobs` SET `jFIRST` = ? WHERE `jID` = ?', [$rank, $job]);        // the job made two lines up
            }
        }
        $count('jobs');
    }
    foreach ($new('courses') as [$name, $cost, $days, $strength, $guard, $labour, $agility, $iq, $desc]) {
        $db->insert('courses', ['crNAME' => $name, 'crDESC' => $desc, 'crCOST' => $cost, 'crDAYS' => $days, 'crSTR' => $strength, 'crGUARD' => $guard, 'crLABOUR' => $labour, 'crAGIL' => $agility, 'crIQ' => $iq]);
        $count('courses');
    }
    foreach ($new('gang_crimes') as [$name, $people, $least, $most, $start, $works, $fails]) {
        $db->insert('orgcrimes', ['ocNAME' => $name, 'ocUSERS' => $people, 'ocSTARTTEXT' => $start, 'ocSUCCTEXT' => $works, 'ocFAILTEXT' => $fails, 'ocMINMONEY' => $least, 'ocMAXMONEY' => $most]);
        $count('gang_crimes');
    }
    // people. A bot is a user nobody can log in as: its password is random and thrown away
    foreach ($new('bots') as [$name, $city, $level, $strength, $agility, $guard, $weapon, $armour, $prize, $gender]) {
        $hp = 50 + 50 * $level;
        $bot = $db->insert('users', ['username' => $name, 'login_name' => 'npc_' . bin2hex(random_bytes(6)), 'userpass' => bin2hex(random_bytes(30)), 'level' => $level, 'user_level' => 0, 'energy' => 10 + 2 * $level, 'maxenergy' => 10 + 2 * $level,
            'will' => 100, 'maxwill' => 100, 'brave' => 3 + 2 * $level, 'maxbrave' => 3 + 2 * $level, 'hp' => $hp, 'maxhp' => $hp, 'location' => $have['cities'][$city], 'gender' => $gender, 'signedup' => time(), 'bankmoney' => -1,
            'equip_primary' => $have['items'][$weapon], 'equip_armor' => $armour === null ? 0 : $have['items'][$armour], 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
        $db->insert('userstats', ['userid' => $bot, 'strength' => $strength, 'agility' => $agility, 'guard' => $guard, 'labour' => 10, 'IQ' => 10]);
        $db->insert('challengebots', ['cb_npcid' => $bot, 'cb_money' => $prize]);
        $count('bots');
    }
    return $made;
}
