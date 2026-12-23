<?php
/**
 * What the club's panel says, against what the game does. Run by tests/v4/shop.py, which hands over the page's own figures
 * as JSON: {benefit: {"tier": 1, "figs": ["About 65 min", "About 30 min"], "text": "..."}}. Each is then tried out with and
 * without a membership, through the functions the pages call. No constant is read for an answer.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $f) {
    require_once $f;
}
require 'global_func.php';
$set = [];
include 'config.php';
require "class/class_db_{$_CONFIG['driver']}.php";
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
$bad = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $bad;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : ' ' . json_encode($detail)) . "\n";
    $bad += $ok ? 0 : 1;
}
const SILENT_CRONS = true;
const CRON_OVERRIDE = true;
require 'crons/CronHandler.php';
$said = json_decode((string)stream_get_contents(STDIN), true);
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$n = fn (string $k, int $i): int => (int)preg_replace('/\D/', '', $said[$k]['figs'][$i] ?? '');
$fresh = function () : void { $GLOBALS['mcc_perks_stale'] = [2 => true, 3 => true]; $GLOBALS['mcc_tier'] = []; };
$be = function (int $tier) use ($db, $fresh): void {
    $db->run("DELETE FROM `v3_perks` WHERE `userid` = 2 AND (`perk` = 'member' OR `perk` LIKE 'up:%')");
    $db->run('UPDATE `users` SET `donatordays` = 0 WHERE `userid` = 2');
    $fresh();
    $tier > 0 && $db->transaction(fn () => member_add(2, $tier, 30));
    $fresh();
};
$db->exec("UPDATE `users` SET `money` = 2000000000, `level` = 50, `jail` = 0, `hospital` = 0, `maxwill` = 100000, `maxenergy` = 100, `laston` = UNIX_TIMESTAMP(), `user_level` = 1 WHERE `userid` IN (2, 3)");
/** Try it as nobody in particular and as the first tier that has it: both have to come to what the page says. */
$both = function (string $k, callable $try, string $what) use ($said, $n, $be): void {
    $got = [];
    foreach ([0, $said[$k]['tier'] - 1, $said[$k]['tier']] as $tier) {
        $be($tier);
        $got[] = $try();
    }
    check($got === [$n($k, 0), $n($k, 0), $n($k, 1)], $what, [$got, $said[$k]]);
};

// ---- energy: turns of the real clock, from empty to full
$db->exec('UPDATE `users` SET `energy` = 0, `donatordays` = IF(`userid` = 2, 9, 0) WHERE `userid` IN (2, 3)');
$full = [];
for ($i = 1; $i <= 40 && count($full) < 2; $i++) {
    CronHandler::getInstance($db)->run('minute-5', 1);
    foreach ($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (2, 3) AND `energy` >= `maxenergy`') as $u) {
        $full[(int)$u['userid']] ??= $i * 5;
    }
    $half = $i * 5 === $n('energy', 1) ? (int)$db->value('SELECT `energy` FROM `users` WHERE `userid` = 3') : ($half ?? -1);
}
check($full[3] === $n('energy', 0) && $full[2] === $n('energy', 1), 'energy fills in the minutes the page says, for a member and for anybody else', [$full, $said['energy']]);
check(preg_match('/Without: (\d+)%/', $said['energy']['text'], $m) === 1 && abs((int)$m[1] - $half) <= 1, 'and the bag beside it hangs as full as the bar would be by then', [$m, $half]);

// and at every size of bar there is, from a newcomer's up
$slow = [];
foreach ([12, 14, 16, 18, 20, 26, 30, 32, 58, 80, 112, 212, 1010] as $size) {
    $db->run('UPDATE `users` SET `energy` = 0, `maxenergy` = ? WHERE `userid` IN (2, 3)', [$size]);
    $took = [];
    for ($i = 1; $i <= 40 && count($took) < 2; $i++) {
        CronHandler::getInstance($db)->run('minute-5', 1);
        foreach ($db->all('SELECT `userid` FROM `users` WHERE `userid` IN (2, 3) AND `energy` >= `maxenergy`') as $u) {
            $took[(int)$u['userid']] ??= $i * 5;
        }
    }
    $db->exec('UPDATE `users` SET `energy` = 0 WHERE `userid` IN (2, 3)');
    CronHandler::getInstance($db)->run('minute-5', 4);          // four turns that came at once
    $once = array_column($db->all('SELECT `userid`, `energy` FROM `users` WHERE `userid` IN (2, 3)'), 'energy', 'userid');
    if (($took[2] ?? 0) !== $n('energy', 1) || abs(($took[3] ?? 0) - $n('energy', 0)) > 5 || abs((int)$once[2] - $size * 4 / 6) > 1 || abs((int)$once[3] - $size * 4 / 12.5) > 1.1) {
        $slow[$size] = [$took, $once];
    }
}
check($slow === [], 'and that is so for a bar of any size, from a newcomer up', $slow);
$db->exec('UPDATE `users` SET `maxenergy` = 100 WHERE `userid` IN (2, 3)');

// ---- how much more of a thing
$both('stall', function () use ($db): int {
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
    $db->exec('DELETE FROM `v3_stall_stock` WHERE `userid` = 2');
    $db->exec("REPLACE INTO `v3_stalls` (`userid`, `name`, `opened`) VALUES (2, 'Odds and ends', 1)");
    $item = (int)$db->value('SELECT MIN(`itmid`) FROM `items`');
    for ($i = 0; $i < 60; $i++) {
        item_add(2, $item, 1);
        if (stall_add(2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [$item]), 1, 5) !== null) {
            return $i;
        }
        $db->run('UPDATE `v3_stall_stock` SET `item` = ? WHERE `userid` = 2 AND `item` = ?', [90000 + $i, $item]);          // and make it another kind of thing
    }
    return -1;
}, 'a stall takes as many kinds of item as the page says');
$both('swap', function () use ($db): int {
    $day = date('Y-m-d');
    $db->exec('DELETE FROM `v3_missions` WHERE `userid` = 2');
    $db->exec('DELETE FROM `v3_perk_uses` WHERE `userid` = 2');
    missions_today(2, 50, $day);
    for ($i = 0; $i < 9 && mission_swap(2, 1, 50, $day) === null; $i++);
    return $i;
}, 'and so many missions can be handed back in a day');
$both('place', function () use ($db): int {
    $db->exec('DELETE FROM `v4_outfit` WHERE `userid` = 2');
    $db->exec('DELETE FROM `v3_perk_uses` WHERE `userid` = 2');
    for ($i = 0; $i < 12 && is_array(outfit_hire(2, 0, time() + $i * 86400)); $i++);
    return $i;
}, 'and so many people will work for you at the highest level');
$both('till', function () use ($db): int {
    $f = ['kind' => 'club', 'size' => 1, 'owner' => 2, 'st' => [], 'works' => []];
    return (int)round(firm_store_room($f) / (firm_goods_for(MCC_FIRMS['club']['uses'][0], firm_gross($f) * MCC_FIRMS['club']['uses'][1] * 100) / 100));
}, 'and a full store lasts so many days');
$both('safe', function () use ($db, $n): int {
    $db->exec("REPLACE INTO `v4_home_fittings` (`userid`, `kind`, `level`, `room`) VALUES (2, 'safe', 5, 1)");
    hide_stash(2, 1, true);
    $db->exec('UPDATE `v4_home` SET `stash` = 0 WHERE `userid` = 2');
    foreach ([$n('safe', 1), $n('safe', 0)] as $sum) {
        if (hide_stash(2, $sum, true) === null) {
            return hide_stash(2, 1, true) === null ? -1 : $sum;
        }
    }
    return -2;
}, 'and the best safe holds that much and not a dollar more');
$both('bay', function () use ($db): int {
    motors_garage(2);
    $most = 2;
    while (isset(MCC_MOTORS_BAY_PRICE[$most + 1])) {
        $most++;
    }
    $db->exec('UPDATE `v4_motor_garage` SET `bays` = ? WHERE `userid` = 2', [$most]);
    $db->exec('DELETE FROM `v4_motor_cars` WHERE `userid` = 2');
    $db->exec('DELETE FROM `v4_motor_jobs` WHERE `userid` = 2');
    $city = (int)$db->value('SELECT `location` FROM `users` WHERE `userid` = 2');
    for ($i = 0; $i < 12; $i++) {
        $key = motors_slot(time())['key'];
        $car = motors_street(2, $city, 50, $key)[1];
        $r = motors_lift(2, $key, $city, 1, $car['model'], array_key_first(MCC_MOTORS_CHANCE));
        if (is_string($r) && str_contains($r, 'lock-up is full')) {
            return $i;
        }
        $db->exec('DELETE FROM `v4_motor_cars` WHERE `userid` = 2');          // whether the car was got is luck; how many there is room for is not
        $db->exec('DELETE FROM `v4_motor_jobs` WHERE `userid` = 2');
        $db->exec('UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `userid` = 2');
        for ($c = 0; $c <= $i; $c++) {
            $db->insert('v4_motor_cars', ['userid' => 2, 'model' => $car['model'], 'paint' => 'black', 'cond' => 50, 'taken' => 1]);
        }
    }
    return -1;
}, 'and the Lock-up has room for that many cars');

// ---- the collector
$db->exec("DELETE FROM `v4_firms` WHERE `owner` = 2");
$be(0);
$firm = firm_open(2, 'garage', 'Tin Lane Motors');
$firm = is_array($firm) ? (int)$firm['id'] : exit("FAIL  no company: {$firm}\n");
$f = firm_get($firm);
$stays = (int)preg_replace('/.*A day of wages and (\d+) days of trade stay.*/s', '$1', $said['collect']['text']);
$left = [];
foreach ([0, $said['collect']['tier'] - 1, $said['collect']['tier']] as $tier) {
    $be($tier);
    $db->exec('UPDATE `v4_firms` SET `till` = 900000 WHERE `id` = ?', [$firm]);
    patron_daily();
    $left[] = firm_get($firm)['till'];
}
check($left === [900000, 900000, firm_reserve($firm) + $stays * firm_gross($f)] && $left[2] < 900000, 'the collector calls for the tiers the page says, and leaves in the till what the page says', [$left, $stays]);

// ---- the lists
$be(1);
$db->exec('DELETE FROM `friendslist`');
$most = $n('lists', 1) - 2000 > 0 ? (int)substr((string)$n('lists', 1), 1) : 0;          // "2 lists of 200"
for ($i = 1; $i < $most; $i++) {
    $db->insert('friendslist', ['fl_ADDER' => 2, 'fl_ADDED' => 100000 + $i, 'fl_COMMENT' => '']);
}
check($most > 0 && contact_add('friends', 2, 3, 'owes me') === null && is_string(contact_add('friends', 2, 1, '')), 'a list takes as many names as the page says, with a note', $most);

// ---- who has what: every tier, every lasting thing
$wrong = [];
foreach (array_keys(MCC_UPGRADES) as $k) {
    for ($t = 0; $t <= count(MCC_TIERS); $t++) {
        $be($t);
        if ((patron_has(2, $k) === 'lent') !== ($t >= ($said[$k]['tier'] ?? 99))) {
            $wrong[] = "{$k} at {$t}";
        }
    }
}
check($wrong === [], 'every lasting thing a membership lends is on the panel, under the tier that has it', $wrong);
$wrong = [];
foreach (array_keys(MCC_UPGRADES) as $k) {
    $be(0);
    $db->exec('UPDATE `users` SET `crystals` = 5000 WHERE `userid` = 2');
    upgrade_buy(2, $k);
    $paid = 5000 - (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = 2');
    if (patron_has(2, $k) !== 'own' || !str_contains($said[$k]['text'], "for good for {$paid} gold")) {
        $wrong[] = [$k, $paid];
    }
}
check($wrong === [], 'and the gold to keep each for good is what the Gold Shop takes', $wrong);

// ---- nothing in it makes anybody stronger
$be(0);
$db->exec("UPDATE `users` SET `hp` = 100, `maxhp` = 100, `crystals` = 0 WHERE `userid` = 2");
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
$body = fn (): array => [$db->row('SELECT `strength`, `agility`, `guard`, `labour`, `IQ` FROM `userstats` WHERE `userid` = 2'), $db->row('SELECT `level`, `exp`, `hp`, `maxhp`, `maxenergy`, `maxbrave`, `maxwill`, `equip_primary`, `equip_secondary`, `equip_armor` FROM `users` WHERE `userid` = 2'),
    array_map(fn (string $k): int|float => bonus_percent(2, $k), array_keys(MCC_BONUS_KINDS)), (int)$db->value('SELECT COUNT(*) FROM `inventory` WHERE `inv_userid` = 2')];
$was = $body();
$wrong = [];
foreach (store_goods() as $g) {
    if ($g['kind'] === 'member') {
        $be(0);
        $db->transaction(fn () => store_give(2, $g['contents']));
        $fresh();
        if ($body() !== $was || member_tier(2) !== $g['contents']['tier']) {
            $wrong[] = $g['name'];
        }
        $gold = (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = 2');
        $db->exec('UPDATE `users` SET `crystals` = 0 WHERE `userid` = 2');
        if ($gold !== $n('envelope', $g['contents']['tier'] - 1)) {
            $wrong[] = [$g['name'], $gold];
        }
    }
}
check($wrong === [], 'joining changes no stat, bar, bonus or weapon, and brings the gold the page says', $wrong);

// ---- everything on the shelves, bought and paid for: what arrives is what the shelf says, and what arrives can be used
$wrong = [];
$db->exec('DELETE FROM `v4_first_buys`');
$set['store_first_bonus'] = '0';
foreach (store_goods(true) as $g) {
    $be(0);
    foreach (['v4_tokens', 'v3_perks', 'v3_perk_uses', 'v4_orders'] as $table) {
        $db->exec("DELETE FROM `{$table}`");
    }
    $db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
    $db->exec('UPDATE `users` SET `crystals` = 0 WHERE `userid` = 2');
    $fresh();
    $o = store_order(2, (int)$g['id'], ['currency' => 'gbp', 'agreed' => true]);
    $r = is_array($o) ? store_credit((int)$o['id'], ['pay_ref' => 'try' . $g['id']]) : $o;
    $fresh();
    $u = $db->row('SELECT `crystals`, `donatordays` FROM `users` WHERE `userid` = 2');
    $t = tokens_of(2);
    $p = perks_of(2);
    // written out as the shelf writes it, from nothing but what the player now has
    $has = array_filter([
        (int)$u['crystals'] > 0 ? number_format((int)$u['crystals']) . ' gold' : '',
        (int)$u['donatordays'] > 0 ? "{$u['donatordays']} days as " . MCC_TIERS[member_tier(2)]['a'] : '',
        (int)$db->value('SELECT COALESCE(SUM(`inv_qty`), 0) FROM `inventory` WHERE `inv_userid` = 2 AND `inv_itemid` = ?', [pass_item()], 0) === 1 ? '1 membership pass' : '',
        $t['refill'] > 0 ? "{$t['refill']} refills (any bar)" : '',
        $t['hours'] > 0 ? "{$t['hours']} hours of finishing now" : '',
        ...array_map(fn (string $k): string => patron_has(2, $k) === 'own' ? lcfirst(MCC_UPGRADES[$k]['name']) : '', array_keys(MCC_UPGRADES)),
        isset($p['name_colour']) && str_contains(perk_name(2, 'player1'), 'color:') ? 'your name in colour' : '',
        ...array_map(fn (string $k): string => isset($p['badge:' . $k]) ? MCC_PERK_BADGES[$k]['name'] . ' pin' : '', array_keys(MCC_PERK_BADGES)),
    ]);
    $says = store_says($g['contents']);
    sort($has);
    sort($says);
    if ($r !== 'credited' || $has !== $says) {
        $wrong[] = [$g['name'], $r, $says, $has];
    }
}
check(count(store_goods()) >= 16 && $wrong === [], 'every pack on the shelves, bought, brings exactly what it says', $wrong);

$db->exec('DELETE FROM `v4_tokens`');
$db->exec('DELETE FROM `v3_perk_uses`');
$db->exec('UPDATE `users` SET `crystals` = 0, `maxenergy` = 100, `maxbrave` = 20, `maxwill` = 100 WHERE `userid` = 2');
token_add(2, 'refill', count(MCC_PERK_REFILLS));
$wrong = [];
foreach (array_keys(MCC_PERK_REFILLS) as $i => $bar) {
    $db->exec("UPDATE `users` SET `{$bar}` = 1 WHERE `userid` = 2");
    $why = perk_refill(2, $bar);
    $now = $db->row("SELECT `{$bar}` AS `a`, `max{$bar}` AS `b`, `crystals` FROM `users` WHERE `userid` = 2");
    if ($why !== null || $now['a'] !== $now['b'] || (int)$now['crystals'] !== 0 || tokens_of(2)['refill'] !== count(MCC_PERK_REFILLS) - 1 - $i) {
        $wrong[] = [$bar, $why, $now, tokens_of(2)];
    }
}
check(isset(MCC_PERK_REFILLS['energy'], MCC_PERK_REFILLS['brave']) && $wrong === [], 'a refill in hand fills any bar to the top, for no gold', $wrong);
$db->exec("UPDATE `users` SET `energy` = 1 WHERE `userid` = 2");
check(is_string(perk_refill(2, 'energy')) && (int)$db->value('SELECT `energy` FROM `users` WHERE `userid` = 2') === 1, 'and with none left and no gold, nothing is filled');

token_add(2, 'hours', 30);
$db->exec('UPDATE `users` SET `course` = 1, `cdays` = 1 WHERE `userid` = 2');
$r = rush_finish(2, 'course', 0);
check(is_array($r) && $r['crystals'] === 0 && $r['left'] === 0 && tokens_of(2)['hours'] === 30 - $r['hours'] && (int)$db->value('SELECT `cdays` FROM `users` WHERE `userid` = 2') === 0, 'hours in hand finish a wait for no gold', [$r, tokens_of(2)]);
// fewer hours than the wait: those go first, and gold pays for the rest
$rest = rush_price(MCC_RUSH_COURSE_DAY - 36000);
$again = function (int $gold) use ($db): void {
    $db->exec("DELETE FROM `v3_perk_uses` WHERE `perk` = 'rush'");
    $db->exec('DELETE FROM `v4_tokens`');
    $db->run('UPDATE `users` SET `course` = 1, `cdays` = 1, `crystals` = ? WHERE `userid` = 2', [$gold]);
    token_add(2, 'hours', 10);
};
$again(100);
$r = rush_finish(2, 'course', 0, $rest);
check(is_array($r) && $r['hours'] === 10 && $r['crystals'] === $rest && $rest < rush_price(MCC_RUSH_COURSE_DAY) && tokens_of(2)['hours'] === 0
    && (int)$db->value('SELECT `crystals` FROM `users` WHERE `userid` = 2') === 100 - $rest, 'too few hours in hand still count, and gold pays only for the rest', $r);
$again(0);
check(is_string(rush_finish(2, 'course', 0)) && tokens_of(2)['hours'] === 10 && (int)$db->value('SELECT `cdays` FROM `users` WHERE `userid` = 2') === 1, 'and when the gold is not there, the hours are not lost either');
$db->exec('UPDATE `users` SET `course` = 0, `cdays` = 0 WHERE `userid` = 2');

// ---- the keepsakes
$be(0);
$db->exec('DELETE FROM `v4_club_gifts`');
$at = fn (int $y, int $m, int $d = 15): int => mktime(12, 0, 0, $m, $d, $y);
check(is_string(club_gift_take(2, $at(2030, 1))) && club_gifts(2) === [], 'somebody who is not a member collects nothing');
$before = null;
foreach ([1, 2, 3] as $t) {
    $be($t);
    $db->exec('DELETE FROM `v4_club_gifts`');
    $was = $db->row('SELECT `money`, `crystals`, `energy`, `brave`, `exp` FROM `users` WHERE `userid` = 2');
    $r = [club_gift_take(2, $at(2030, 1, 1)), is_string(club_gift_take(2, $at(2030, 1, 31))), club_gift_take(2, $at(2030, 2, 1)), club_gifts(2), $db->row('SELECT `money`, `crystals`, `energy`, `brave`, `exp` FROM `users` WHERE `userid` = 2') === $was];
    $before ??= $r;
    check($r === $before && $r === [null, true, null, [1 => [2030], 2 => [2030]], true], 'a ' . MCC_TIERS[$t]['name'] . ' collects one in a calendar month and the next in the next, and it is worth nothing', $r);
}
$be(0);
$db->exec('DELETE FROM `v4_club_gifts`');
$db->exec('DELETE FROM `inventory` WHERE `inv_userid` = 2');
item_add(2, pass_item(), 1);
item_use(2, (int)$db->value('SELECT `inv_id` FROM `inventory` WHERE `inv_userid` = 2'));
$fresh();
check(member_tier(2) === 1 && club_gift_take(2, $at(2030, 3)) === null, 'a membership from a pass counts just the same');
for ($m = 1; $m <= 12; $m++) {
    club_gift_take(2, $at(2030, $m));
}
club_gift_take(2, $at(2031, 5));
$be(0);
$shelf = club_shelf(2, false, $at(2031, 6));
check(count(club_gifts(2)) === 12 && substr_count($shelf, "class='got") === 12 && str_contains($shelf, 'All twelve') && str_contains($shelf, '2030, 2031') && !str_contains($shelf, '<button'), 'a year fills the shelf, a second one adds its date, and it all stays when the membership ends');
check(count(array_unique(array_map('club_gift_art', range(1, 12)))) === 12 && count(array_unique(array_column(MCC_CLUB_GIFTS, 0))) === 12 && !preg_match('/random_int|mt_rand|rand\(|shuffle/', (string)file_get_contents('engine/mods/ClubRoom.php')), 'twelve different things, each drawn, and none of it left to chance');
$db->exec('DELETE FROM `v4_club_gifts`');
$be(0);
echo "club done\n";
exit($bad ? 1 : 0);
