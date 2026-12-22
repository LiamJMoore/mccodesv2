<?php
declare(strict_types=1);

/**
 * The ready-made city: everything a new game needs to be worth playing on its first night, put in at one go. Used by
 * the installer, by Staff > Ready-made City, and by tools/dev/setup.php --world. Nothing loads this file otherwise.
 *
 * It only ever fills an empty game. If anything it would add is already there (one crime, one item, a second city),
 * it says so and changes nothing, so a game somebody has built can never be written over.
 */
const MCC_WORLD_EMPTY = ['crimes' => 'crimes', 'crimegroups' => 'crime groups', 'items' => 'items', 'shops' => 'shops', 'shopitems' => 'shop stock', 'jobs' => 'jobs', 'jobranks' => 'job ranks', 'courses' => 'courses',
    'challengebots' => 'challenge bots', 'orgcrimes' => 'gang crimes', 'v3_recipes' => 'crafting recipes'];

/** The whole data set, as the files beside this one hold it. */
function world_data(): array
{
    static $all = null;
    return $all ??= array_merge(require __DIR__ . '/places.php', require __DIR__ . '/items.php', ['crimes' => require __DIR__ . '/crimes.php'], require __DIR__ . '/people.php');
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

/**
 * Put the city in. Returns what was added (as world_size() lists it), or a string saying why nothing was.
 * One transaction: a game gets all of it or none of it. Two requests at once wait for each other, and the second is refused.
 */
function world_install(): array|string
{
    global $db;
    schema_upgrade();               // the workshop's tables belong to the engine, and a brand new game does not have them yet
    if ((int)$db->value("SELECT GET_LOCK('mcc_world', 20)") !== 1) {
        return 'Somebody else is doing this at the moment.';
    }
    try {
        $why = world_blocked();
        if ($why === null) {
            $db->transaction(fn () => world_write(world_data()));
        }
    } finally {
        $db->value("SELECT RELEASE_LOCK('mcc_world')");
    }
    return $why ?? world_size();
}

/** The writing itself. Called inside world_install()'s transaction. */
function world_write(array $w): void
{
    global $db;
    // places. City 1 and house 1 come with every game: they are renamed only if they still have the names they came with
    foreach ($w['cities'] as $id => [$name, $level, $desc]) {
        if ($id === 1 && $db->value('SELECT 1 FROM `cities` WHERE `cityid` = 1') !== null) {
            $db->exec("UPDATE `cities` SET `cityname` = ?, `citydesc` = ? WHERE `cityid` = 1 AND `cityname` = 'Default City'", [$name, $desc]);
            continue;
        }
        $db->insert('cities', ['cityid' => $id, 'cityname' => $name, 'citydesc' => $desc, 'cityminlevel' => $level]);
    }
    foreach ($w['houses'] as [$name, $price, $will]) {
        if ($will === 100 && $db->value('SELECT 1 FROM `houses` WHERE `hWILL` = 100') !== null) {
            $db->exec("UPDATE `houses` SET `hNAME` = ? WHERE `hWILL` = 100 AND `hNAME` = 'Default House'", [$name]);
            continue;
        }
        $db->insert('houses', ['hNAME' => $name, 'hPRICE' => $price, 'hWILL' => $will]);
    }
    // things
    $type = [];
    foreach ($w['types'] as $key => $name) {
        $type[$key] = (int)($db->value('SELECT `itmtypeid` FROM `itemtypes` WHERE `itmtypename` = ?', [$name]) ?? $db->insert('itemtypes', ['itmtypename' => $name]));
    }
    $item = [];
    foreach ($w['items'] as $key => [$kind, $name, $buy, $sell, $desc, $more]) {
        $row = ['itmtype' => $type[$kind], 'itmname' => $name, 'itmdesc' => $desc, 'itmbuyprice' => $buy, 'itmsellprice' => $sell, 'itmbuyable' => $buy > 0 ? 1 : 0, 'weapon' => $more['weapon'] ?? 0, 'armor' => $more['armor'] ?? 0];
        for ($i = 1; $i <= 3; $i++) {
            $does = $more['does'][$i - 1] ?? null;
            $row["effect{$i}_on"] = $does === null ? 0 : 1;
            $row["effect{$i}"] = $does === null ? '' : world_effect(...$does);
        }
        $item[$key] = $db->insert('items', $row);
    }
    foreach ($w['shops'] as [$city, $name, $desc, $stock]) {
        $shop = $db->insert('shops', ['shopLOCATION' => $city, 'shopNAME' => $name, 'shopDESCRIPTION' => $desc]);
        foreach ($stock as $key) {
            $db->insert('shopitems', ['sitemSHOP' => $shop, 'sitemITEMID' => $item[$key]]);
        }
    }
    foreach ($w['recipes'] as [$name, $makes, $qty, $level, $fee, $needs]) {
        $recipe = $db->insert('v3_recipes', ['name' => $name, 'result_item' => $item[$makes], 'result_qty' => $qty, 'min_level' => $level, 'cost' => $fee, 'enabled' => 1]);
        foreach ($needs as $key => $n) {
            $db->insert('v3_recipe_parts', ['recipe' => $recipe, 'item' => $item[$key], 'qty' => $n]);
        }
    }
    // things to do
    $order = 0;
    foreach ($w['crimes'] as $group => $crimes) {
        $g = $db->insert('crimegroups', ['cgNAME' => $group, 'cgORDER' => ++$order]);
        foreach ($crimes as $c) {
            [$name, $brave, $cash, $chance, $jail, $reason, $start, $works, $fails, $caught] = $c;
            $more = $c[10] ?? [];
            $db->insert('crimes', ['crimeNAME' => $name, 'crimeBRAVE' => $brave, 'crimePERCFORM' => world_formula($brave, $chance), 'crimeSUCCESSMUNY' => $cash, 'crimeSUCCESSCRYS' => $more['crystals'] ?? 0,
                'crimeSUCCESSITEM' => isset($more['item']) ? $item[$more['item']] : 0, 'crimeGROUP' => $g, 'crimeITEXT' => $start, 'crimeSTEXT' => $works, 'crimeFTEXT' => $fails, 'crimeJTEXT' => $caught,
                'crimeJAILTIME' => $jail, 'crimeJREASON' => $reason, 'crimeXP' => $brave]);
        }
    }
    foreach ($w['jobs'] as [$name, $owner, $desc, $ranks]) {
        $job = $db->insert('jobs', ['jNAME' => $name, 'jDESC' => $desc, 'jOWNER' => $owner]);
        foreach ($ranks as $i => [$title, $pay, $iq, $labour, $strength, $need_iq, $need_labour, $need_strength]) {
            $rank = $db->insert('jobranks', ['jrNAME' => $title, 'jrJOB' => $job, 'jrPAY' => $pay, 'jrIQG' => $iq, 'jrLABOURG' => $labour, 'jrSTRG' => $strength, 'jrIQN' => $need_iq, 'jrLABOURN' => $need_labour, 'jrSTRN' => $need_strength]);
            if ($i === 0) {
                $db->exec('UPDATE `jobs` SET `jFIRST` = ? WHERE `jID` = ?', [$rank, $job]);
            }
        }
    }
    foreach ($w['courses'] as [$name, $cost, $days, $strength, $guard, $labour, $agility, $iq, $desc]) {
        $db->insert('courses', ['crNAME' => $name, 'crDESC' => $desc, 'crCOST' => $cost, 'crDAYS' => $days, 'crSTR' => $strength, 'crGUARD' => $guard, 'crLABOUR' => $labour, 'crAGIL' => $agility, 'crIQ' => $iq]);
    }
    foreach ($w['gang_crimes'] as [$name, $people, $least, $most, $start, $works, $fails]) {
        $db->insert('orgcrimes', ['ocNAME' => $name, 'ocUSERS' => $people, 'ocSTARTTEXT' => $start, 'ocSUCCTEXT' => $works, 'ocFAILTEXT' => $fails, 'ocMINMONEY' => $least, 'ocMAXMONEY' => $most]);
    }
    // people. A bot is a user nobody can log in as: its password is random and thrown away
    foreach ($w['bots'] as [$name, $city, $level, $strength, $agility, $guard, $weapon, $armour, $prize, $gender]) {
        $hp = 50 + 50 * $level;
        $bot = $db->insert('users', ['username' => $name, 'login_name' => 'npc_' . bin2hex(random_bytes(6)), 'userpass' => bin2hex(random_bytes(30)), 'level' => $level, 'user_level' => 0, 'energy' => 10 + 2 * $level, 'maxenergy' => 10 + 2 * $level,
            'will' => 100, 'maxwill' => 100, 'brave' => 3 + 2 * $level, 'maxbrave' => 3 + 2 * $level, 'hp' => $hp, 'maxhp' => $hp, 'location' => $city, 'gender' => $gender, 'signedup' => time(), 'bankmoney' => -1,
            'equip_primary' => $item[$weapon], 'equip_armor' => $armour === null ? 0 : $item[$armour], 'display_pic' => '', 'staffnotes' => '', 'voted' => '', 'user_notepad' => '']);
        $db->insert('userstats', ['userid' => $bot, 'strength' => $strength, 'agility' => $agility, 'guard' => $guard, 'labour' => 10, 'IQ' => 10]);
        $db->insert('challengebots', ['cb_npcid' => $bot, 'cb_money' => $prize]);
    }
    // settings and words, only where they are still as they came
    $db->exec("UPDATE `settings` SET `conf_value` = ? WHERE `conf_name` = 'willp_item' AND `conf_value` = '0'", [(string)$item['willpower']]);
    $db->exec("UPDATE `papercontent` SET `content` = ? WHERE `content` LIKE 'Here you can put game news%'", [$w['news']]);
    if ((int)$db->value('SELECT COUNT(*) FROM `forum_forums`') === 0) {
        foreach ($w['forums'] as [$name, $desc]) {
            $db->insert('forum_forums', ['ff_name' => $name, 'ff_desc' => $desc, 'ff_lp_poster_name' => '', 'ff_auth' => 'public']);
        }
    }
}
