<?php
declare(strict_types=1);

require_once __DIR__ . '/World.php';

/**
 * One file of more/ as a schema step: the list of statements that puts it, once, into a game that is already running.
 *
 * Staff > Ready-made City can add what is missing too, but somebody has to press it, and it adds everything that is
 * missing, whether it is new or was thrown out on purpose. This adds one file and nothing else. The rules:
 *   - only where the ready-made city is. A game of somebody's own making gets nothing; nor does an empty one, which is
 *     about to be filled from the same file.
 *   - it only inserts. An item, a shop or a recipe the game already has by that name is left as it is.
 *   - every number is looked up by name: item, kind, city, shop. A kind that staff have renamed is known by the things in
 *     it, a city by its number. A city that is gone gets no shop.
 *   - nothing of staff's goes into a shop that would buy it back for as much, or into a recipe that would pay.
 *   - half done and started again, it does the other half.
 *
 * A step is applied once, so what is added to a file of more/ after its step has gone out needs a step of its own.
 */
/** Text for a statement. The data has no backslashes and no question marks to trip over (tests/v4/goods_data.php). */
function topup_text(string $s): string
{
    if (str_contains($s, '\\') || preg_match('/[^\x20-\x7E]/', $s)) {
        throw new LogicException("Not for a schema step: {$s}");
    }
    return "'" . str_replace("'", "''", $s) . "'";
}

/** Old things of a kind, by which a ready-made city is known and a renamed kind is found. */
function topup_known(array $old, string $kind = ''): array
{
    $names = [];
    foreach ($old['items'] as $item) {
        if ($kind === '' || $item[0] === $kind) {
            $names[] = $item[1];
        }
    }
    return $names;
}

function topup_list(array $names): string
{
    return implode(', ', array_map(topup_text(...), $names));
}

/** The statements. $file is what more/ returned; it may hold types, items, shops and recipes. */
function topup_sql(array $file): array
{
    if (array_diff(array_keys($file), ['types', 'items', 'shops', 'recipes']) !== []) {
        throw new LogicException('topup_sql() knows types, items, shops and recipes.');
    }
    $all = world_data();
    $old = ['items' => array_diff_key($all['items'], $file['items'] ?? [])];
    // a dozen old things from all over the list: with four of them still about, this is the ready-made city
    $known = array_values(array_filter(topup_known($old), fn (int $i): bool => $i % intdiv(count($old['items']), 12) === 0, ARRAY_FILTER_USE_KEY));
    $here = '(SELECT COUNT(*) FROM `items` AS k WHERE k.`itmname` IN (' . topup_list($known) . ')) >= 4';
    $item = fn (string $key): string => '(SELECT MIN(i.`itmid`) FROM `items` AS i WHERE i.`itmname` = ' . topup_text($all['items'][$key][1]) . ')';
    $out = $type = [];
    foreach (array_unique(array_column($file['items'] ?? [], 0)) as $kind) {
        $name = topup_text($all['types'][$kind]);
        $these = topup_known($old, $kind);
        $type[$kind] = '(SELECT MIN(t.`itmtypeid`) FROM `itemtypes` AS t WHERE t.`itmtypename` = ' . $name . ')';
        if ($these !== []) {                       // renamed? then it is whatever most of its old things are now
            $type[$kind] = "COALESCE({$type[$kind]}, (SELECT o.`itmtype` FROM `items` AS o INNER JOIN `itemtypes` AS u ON u.`itmtypeid` = o.`itmtype` WHERE o.`itmname` IN (" . topup_list($these) . ') GROUP BY o.`itmtype` ORDER BY COUNT(*) DESC, o.`itmtype` LIMIT 1))';
        }
        $out[] = "INSERT INTO `itemtypes` (`itmtypename`) SELECT {$name} FROM DUAL WHERE {$here} AND {$type[$kind]} IS NULL";
    }
    foreach ($file['items'] ?? [] as [$kind, $name, $buy, $sell, $desc, $more]) {
        $row = ['itmtype' => $type[$kind], 'itmname' => topup_text($name), 'itmdesc' => topup_text($desc), 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => $buy > 0 ? 1 : 0,
            'weapon' => $more['weapon'] ?? 0, 'armor' => $more['armor'] ?? 0];
        for ($i = 1; $i <= 3; $i++) {
            $does = $more['does'][$i - 1] ?? null;
            $row["effect{$i}_on"] = $does === null ? 0 : 1;
            $row["effect{$i}"] = $does === null ? "''" : topup_text(world_effect(...$does));
        }
        $out[] = 'INSERT INTO `items` (`' . implode('`, `', array_keys($row)) . '`) SELECT ' . implode(', ', $row) . " FROM DUAL WHERE {$here} AND NOT EXISTS (SELECT 1 FROM `items` AS x WHERE x.`itmname` = {$row['itmname']})";
    }
    foreach ($file['shops'] ?? [] as [$city, $name, $desc, $stock]) {
        [$n, $d] = [topup_text($name), topup_text($desc)];
        $at = 'COALESCE((SELECT MIN(c.`cityid`) FROM `cities` AS c WHERE c.`cityname` = ' . topup_text($all['cities'][$city][0]) . "), (SELECT c.`cityid` FROM `cities` AS c WHERE c.`cityid` = {$city}))";
        $out[] = "INSERT INTO `shops` (`shopLOCATION`, `shopNAME`, `shopDESCRIPTION`) SELECT {$at}, {$n}, {$d} FROM DUAL WHERE {$here} AND {$at} IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `shops` AS x WHERE x.`shopNAME` = {$n})";
        $names = topup_list(array_map(fn (string $key): string => $all['items'][$key][1], $stock));
        // a shop of staff's own by this name has other words over the door, and keeps its own shelves
        $out[] = "INSERT INTO `shopitems` (`sitemSHOP`, `sitemITEMID`) SELECT s.`shopID`, i.`itmid` FROM `shops` AS s INNER JOIN `items` AS i ON i.`itmname` IN ({$names})
            WHERE s.`shopNAME` = {$n} AND s.`shopDESCRIPTION` = {$d} AND i.`itmbuyable` = 1 AND i.`itmbuyprice` > 0 AND i.`itmsellprice` < i.`itmbuyprice`
              AND NOT EXISTS (SELECT 1 FROM `items` AS f WHERE f.`itmname` = i.`itmname` AND f.`itmid` < i.`itmid`)
              AND NOT EXISTS (SELECT 1 FROM `shopitems` AS x WHERE x.`sitemSHOP` = s.`shopID` AND x.`sitemITEMID` = i.`itmid`)
            ORDER BY FIELD(i.`itmname`, {$names})";
    }
    foreach ($file['recipes'] ?? [] as [$name, $makes, $qty, $level, $fee, $needs]) {
        $n = topup_text($name);
        $cost = [(string)$fee];
        foreach ($needs as $key => $many) {
            $cost[] = "{$many} * (SELECT IF(p.`itmbuyable` = 1 AND p.`itmbuyprice` > 0, p.`itmbuyprice`, p.`itmsellprice`) FROM `items` AS p WHERE p.`itmid` = {$item($key)})";
        }
        $out[] = "INSERT INTO `v3_recipes` (`name`, `result_item`, `result_qty`, `min_level`, `cost`, `enabled`) SELECT {$n}, {$item($makes)}, {$qty}, {$level}, {$fee}, 1 FROM DUAL
            WHERE {$here} AND NOT EXISTS (SELECT 1 FROM `v3_recipes` AS x WHERE x.`name` = {$n})
              AND {$qty} * (SELECT m.`itmsellprice` FROM `items` AS m WHERE m.`itmid` = {$item($makes)}) < " . implode(' + ', $cost);
        foreach ($needs as $key => $many) {
            $out[] = "INSERT INTO `v3_recipe_parts` (`recipe`, `item`, `qty`) SELECT r.`id`, {$item($key)}, {$many} FROM `v3_recipes` AS r WHERE r.`name` = {$n} AND r.`result_item` = {$item($makes)}
                AND {$item($key)} IS NOT NULL AND NOT EXISTS (SELECT 1 FROM `v3_recipe_parts` AS x WHERE x.`recipe` = r.`id` AND x.`item` = {$item($key)})";
        }
    }
    return $out;
}
