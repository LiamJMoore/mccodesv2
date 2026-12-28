<?php
/**
 * LMCodes: Old Man Harrow's money and what it buys (engine/mods/HarrowVault.php), and those who have had enough of him (HarrowPlots.php): that neither ever reaches a player, that two clicks are one, and that it always mends by itself.
 * tests/v4/harrow_vault.py runs this against a fresh game:  php tests/v4/harrow_vault_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'StaffUi', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
    require_once "engine/{$f}.php";
}
foreach (glob('engine/mods/*.php') as $mod) {
    require_once $mod;
}
require 'global_func.php';
require 'class/class_db_mysqli.php';
require 'config.php';
$db = new database();
$db->configure($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
$db->connect();
schema_upgrade();
$set = array_column($db->all('SELECT `conf_name`, `conf_value` FROM `settings`'), 'conf_value', 'conf_name');
$ir = $db->row('SELECT * FROM `users` WHERE `userid` = 1');
$userid = 1;
if (($argv[1] ?? '') === 'spend') {                      // one of several hands in the same vault
    echo json_encode(harrow_spend($argv[2], (int)$argv[3], (int)$argv[4], 1));
    exit(0);
}
if (($argv[1] ?? '') === 'out') {
    $n = 0;
    for ($i = 0; $i < 40; $i++) {
        $n += harrow_out((int)$argv[2], time()) ? 1 : 0;
    }
    echo json_encode($n);
    exit(0);
}
if (($argv[1] ?? '') === 'peace') {
    echo json_encode(harrow_plot_deal((int)$argv[2], 'peace', 0, 1));
    exit(0);
}
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 900)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
/** The same thing, $n times at once: what each of them was told. */
$hands = function (int $n, string ...$args): array {
    for ($i = 0; $i < $n; $i++) {
        $h[$i] = proc_open([PHP_BINARY, __FILE__, ...$args], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes[$i]);
    }
    for ($i = 0; $i < $n; $i++) {
        $said[] = json_decode((string)stream_get_contents($pipes[$i][1]), true);
        proc_close($h[$i]);
    }
    return $said;
};
$errors = tempnam(sys_get_temp_dir(), 'hv');
ini_set('error_log', $errors);

echo "# a city of our own\n";
$db->exec("UPDATE `settings` SET `conf_value` = '320' WHERE `conf_name` = 'resident_target'");
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
resident_move_in(320);
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$theirs = '`userid` IN (SELECT `userid` FROM `v4_residents`)';
$db->exec("UPDATE `users` SET `level` = 45, `money` = 40000, `jail` = 0, `hospital` = 0, `gang` = 0, `location` = 1 WHERE `user_level` = 0 AND {$theirs}");
$db->exec("UPDATE `v4_residents` SET `home` = 1, `rival` = 0, `temper` = 'cold'");
$db->exec('DELETE FROM `v4_resident_sway`');
$db->exec('DELETE FROM `v4_resident_means`');
$db->exec('DELETE FROM `v4_hall_terms`');
foreach (array_slice($ids, 0, 260) as $i => $id) {       // the later, the richer
    $db->insert('v4_resident_means', ['userid' => $id, 'saved' => 1000000 + 20000 * $i, 'worth' => 1000000 + 20000 * $i, 'at' => time(), 'next' => time() + 9 * 86400]);
}
$club = function (string $n, int $from, int $size) use ($db, $ids): int {
    $who = array_slice($ids, $from, $size);
    $g = $db->insert('gangs', ['gangNAME' => "The {$n} Boys (residents)", 'gangPREF' => $n[0], 'gangDESC' => '', 'gangRESPECT' => 200, 'gangPRESIDENT' => $who[0], 'gangVICEPRES' => $who[1], 'gangCAPACITY' => 20, 'gangAMENT' => '', 'gangMONEY' => 60000]);
    $db->insert('v4_gang', ['gang' => $g, 'week' => turf_week()]);
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (' . implode(',', $who) . ')', [$g]);
    $db->insert('v4_resident_gangs', ['gang' => $g, 'charter' => 'test' . $n, 'city' => 1, 'made' => time() - 30 * 86400, 'feud' => time() + 9 * 86400, 'size' => 6, 'members' => $size, 'near' => 45, 'due' => time() + 9 * 86400]);
    return $g;
};
[$A, $B, $C, $D] = [$club('Alder', 0, 8), $club('Birch', 8, 8), $club('Cedar', 16, 8), $club('Fir', 24, 8)];
firm_world();
$shop = function (int $i, string $kind, string $name) use ($db, $ids): int {
    $db->exec('UPDATE `users` SET `money` = 5000000 WHERE `userid` = ?', [$ids[$i]]);
    $f = firm_open($ids[$i], $kind, $name);
    $db->exec("UPDATE `v4_firms` SET `npc` = 1, `city` = 1, `till` = 0, `opened` = ?, `name` = CONCAT(`name`, ' (resident)') WHERE `id` = ?", [time() - 20 * 86400, $f['id']]);
    return (int)$f['id'];
};
[$F1, $F2, $F3] = [$shop(40, 'garage', 'Finch Garage'), $shop(41, 'laundry', 'Wren Laundry'), $shop(42, 'press', 'Robin Press')];
$post = fn (int $firm, string $kind, int $who): int => $db->insert('v4_firm_staff', ['firm' => $firm, 'userid' => $who, 'post' => array_key_first(MCC_FIRMS[$kind]['posts']), 'wage' => 500, 'since' => time() - 90000]);
$post($F1, 'garage', $ids[50]);
$db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000, `location` = 1, `jail` = 0, `hospital` = 0, `gang` = 0 WHERE `user_level` <> 0');
$mine = (int)firm_open(2, 'garage', 'Honest Motors')['id'];
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 1', [$D]);                   // the Fir Boys have a player among them
$post($F2, 'laundry', 3);                                                              // and the laundry has one behind the counter
$players = fn (): array => ['users' => $db->all('SELECT * FROM `users` WHERE `user_level` <> 0 ORDER BY `userid`'), 'bags' => $db->all('SELECT * FROM `inventory` WHERE `inv_userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0) ORDER BY `inv_id`'),
    'firm' => $db->all('SELECT * FROM `v4_firms` WHERE `npc` = 0 ORDER BY `id`'), 'laundry' => $db->all('SELECT * FROM `v4_firms` WHERE `id` = ?', [$F2]), 'crew' => $db->all('SELECT * FROM `v4_firm_staff` WHERE `userid` < 10 ORDER BY `userid`'), 'fir' => $db->all('SELECT * FROM `gangs` WHERE `gangID` = ?', [$D]),
    'kitty' => $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$D]), 'vaults' => $db->all('SELECT `gangID`, `gangMONEY`, `gangCRYSTALS`, `gangPRESIDENT` FROM `gangs` ORDER BY `gangID`'), 'owner' => $one('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[41]]),
    'funds' => $db->all('SELECT * FROM `v4_hall_fund` ORDER BY `city`'), 'ledger' => $one('SELECT COUNT(*) FROM `v3_ledger` WHERE `userid` IN (SELECT `userid` FROM `users` WHERE `user_level` <> 0)')];
$before = $players();
$same = function (string $when) use ($players, &$before): void {
    $now = $players();
    check($now === $before, "{$when}: no player, nothing with a player in it and no vault of a gang has a dollar more or less", array_keys(array_filter($now, fn (mixed $v, string $k): bool => $v !== $before[$k], ARRAY_FILTER_USE_BOTH)));
};
/** What he has, and an opinion for everybody: $loyal for all, on a quiet day. */
$him = function (int $vault, int $rate, int $heat, int $loyal = 60) use ($db): void {
    $db->exec('UPDATE `v4_harrow` SET `rate` = ?, `rate_was` = ?, `rate_at` = 0, `heat` = ?, `heat_at` = ?, `strike` = 0, `cap` = 0, `cap_until` = 0, `vault` = ?, `taken` = ?, `spent` = 0, `lost` = 0, `day` = 0, `day_spent` = 0 WHERE `id` = 1', [$rate, $rate, $heat, time(), $vault, $vault]);
    $db->exec('DELETE FROM `v4_harrow_log`');
    $db->exec('DELETE FROM `v4_harrow_payers`');
    $db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`) SELECT 'man', `userid`, 1, ?, ?, ? FROM `v4_resident_means`", [$loyal, time(), time() + 86400]);
    $db->exec("INSERT INTO `v4_harrow_payers` (`kind`, `id`, `city`, `loyal`, `at`, `next`, `seen`) SELECT 'gang', `gang`, 1, ?, ?, ?, `kitty` FROM `v4_resident_gangs`", [$loyal, time(), time() + 86400]);
    harrow(true);
};
$adds = function (): bool {
    $h = harrow(true);
    return $h['vault'] === $h['taken'] - $h['spent'] - $h['lost'] && $h['vault'] >= 0;
};
$him(50000000, 10, 80);
check(count($ids) >= 300 && string_players_in([$D]) && !string_players_in([$A, $B, $C]) && string_firm_free($F1) && !string_firm_free($F2), 'residents with money put by, gangs, companies, and players among them', count($ids));

echo "\n# out of the vault\n";
check(!harrow_out(0, time()) && !harrow_out(-5, time()) && !harrow_out(10000001, time()) && harrow_out(6000000, time()) && !harrow_out(4000001, time()) && harrow_out(4000000, time()) && !harrow_out(1, time()), 'a fifth of it goes out in a day, to the dollar', harrow(true));
check($adds() && harrow()['day_spent'] === 10000000 && harrow_spend_room() === ['vault' => 40000000, 'left' => 0, 'most' => ['gang' => 0, 'firm' => 0, 'rise' => 0]], 'and what is there is what came in, less what went out', harrow_spend_room());
check(harrow_out(8000000, time() + 86400) && harrow(true)['day_spent'] === 8000000 && !harrow_out(1, time() + 86400), 'the next day has a fifth of its own', harrow());
$him(1000000, 10, 80);
$n = $hands(4, 'out', '3000');
check(array_sum($n) === 66 && harrow(true)['spent'] === 198000 && $adds(), 'four hands in it at once have the day\'s limit between them, and no more', [$n, harrow()]);

echo "\n# who can have any\n";
$him(50000000, 10, 80);
$rich = $ids[259];
$bar = fn (string $k, int $id, int $n = 20000): ?string => harrow_spend_bar($k, $id, $n);
check($bar('gang', $D) !== null && $bar('gang', 999999) !== null && $bar('gang', -1) !== null && $bar('gang', $A) === null, 'a gang of residents, and not one with a player in it', $bar('gang', $A));
check($bar('firm', $F2) !== null && $bar('firm', $mine) !== null && $bar('firm', 0) !== null && $bar('firm', $F1) === null, 'a company of residents, and not one where a player works, nor a player\'s', $bar('firm', $F1));
check($bar('rise', 1) !== null && $bar('rise', $rich) !== null && $bar('rise', $ids[270]) !== null && $bar('rise', $ids[41]) !== null && $bar('rise', $ids[60]) === null, 'a resident with drive: not a player, nor the rich, nor who has no wish for it, nor the owner of a company with a player in it', $bar('rise', $ids[60]));
check($bar('sofa', 1) !== null && $bar('gang', $A, 0) !== null && $bar('gang', $A, -500) !== null && $bar('gang', $A, 900000000) !== null && $bar('rise', $ids[60], 3000001) !== null, 'nothing for nothing, and no more than they can use or than goes out at once');
$db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '1';
$shut = $bar('gang', $A);
$db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
$set['resident_paused'] = '0';
check($shut !== null && str_contains($shut, 'standing still'), 'nor while they stand still', $shut);
$menu = harrow_spend_menu();
check(array_diff([$A, $B, $C], array_keys($menu['gang'])) === [] && !isset($menu['gang'][$D]) && isset($menu['firm'][$F1], $menu['firm'][$F3]) && !isset($menu['firm'][$F2]) && !isset($menu['firm'][$mine]) && count($menu['rise']) === MCC_HARROW_SPEND_MENU && !isset($menu['rise'][$rich]) && !isset($menu['rise'][$ids[41]]), 'the form knows as much', $menu);
$bad = [];
foreach ($menu as $k => $all) {
    foreach ($all as $id => $m) {
        harrow_spend_bar($k, $id, $m['most']) === null || $bad[] = [$k, $id, $m, harrow_spend_bar($k, $id, $m['most'])];
    }
}
check($bad === [], 'and whatever it offers can be had, at the most it says', $bad);

echo "\n# a gang\n";
$most = $menu['gang'][$A]['most'];
$had = $one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]);
$heat = harrow(true)['heat'];
$said = $hands(3, 'spend', 'gang', (string)$A, (string)$most);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1, 'three clicks at once are one gift', $said);
check($one('SELECT `kitty` FROM `v4_resident_gangs` WHERE `gang` = ?', [$A]) === $had + $most && harrow(true)['spent'] === $most && $adds(), 'it is in the kitty, and out of the vault');
check($one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `kind` = 'spend' AND `gang` = ? AND `money` = ? AND `staff` = 1", [$A, $most]) === 1 && $one("SELECT COUNT(*) FROM `stafflog` WHERE `action` LIKE 'Old Man Harrow:%'") === 1, 'with a line in his book and one in the staff log');
$p = $db->row("SELECT `favour`, `loyal`, `seen` FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ?", [$A]);
check((int)$p['favour'] === 30 && (int)$p['loyal'] === 75 && (int)$p['seen'] === $had + $most && abs(harrow()['heat'] - $heat) <= 5, 'they remember it, he does not ask for his share of it back, and the neighbours say very little', $p);
check(!harrow_spend('gang', $A, 5000, 1)['ok'], 'and not again the next day');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$B]);                    // between the form and the button
check(!harrow_spend('gang', $B, 5000, 1)['ok'] && harrow(true)['spent'] === $most, 'a gang a player has gone into since is refused');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 4');
$same('after the gangs');

echo "\n# a company\n";
$f = firm_get($F1);
$f['st']['arrears'] = 9000;
firm_save($f);
$db->insert('v4_firm_owed', ['firm' => $F1, 'userid' => $ids[50], 'amount' => 700]);
$purse = $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$ids[50]]);
$by = (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[50]], 0);
$most = harrow_spend_menu()['firm'][$F1]['most'];
$r = harrow_spend('firm', $F1, $most, 1);
$f = firm_get($F1);
check($r['ok'] && (int)$f['st']['arrears'] === 0 && $f['till'] === $most - 9700 && firm_owed_total($F1) === 0 && $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$ids[50]]) === $purse && (int)$db->value('SELECT `saved` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[50]], 0) === $by + 700, 'the rent is paid, and the wages that were owing, into what a resident has put by and not into a pocket, and the rest is a float', [$r, $f['till'], $most]);
check($most <= MCC_FIRMS['garage']['price'] * MCC_HARROW_FIRM_PART / 100 && harrow_firm_needs($f) === null && !harrow_spend('firm', $F1, 5000, 1)['ok'], 'no more than a part of what it cost to open, and it needs no more', $most);
$note = (string)$db->value('SELECT `text` FROM `v4_firm_log` WHERE `firm` = ? ORDER BY `id` DESC LIMIT 1', [$F1]);
check($note !== '' && !str_contains($note, 'Harrow'), 'its diary knows that somebody paid, and not who', $note);
$db->insert('v4_firm_asks', ['firm' => $F3, 'userid' => 4, 'post' => array_key_first(MCC_FIRMS['press']['posts']), 'wage' => 100, 'side' => 'asks', 'at' => time()]);
check(!harrow_spend('firm', $F3, 5000, 1)['ok'], 'one that a player has just asked for a post at is refused');
$db->exec('DELETE FROM `v4_firm_asks` WHERE `userid` = 4');
$same('after the companies');

echo "\n# somebody's rise\n";
$who = $ids[60];
$was = $db->row('SELECT `saved`, `worth` FROM `v4_resident_means` WHERE `userid` = ?', [$who]);
$r = harrow_spend('rise', $who, 1000000, 1);
$now = $db->row('SELECT `saved`, `worth` FROM `v4_resident_means` WHERE `userid` = ?', [$who]);
check($r['ok'] && (int)$now['worth'] === (int)$was['worth'] + 1000000 && abs((int)$now['saved'] - (int)$was['saved'] - 1000000) < 5000, 'it is with what they have put by', [$r, $was, $now]);
check($one('SELECT `money` + GREATEST(`bankmoney`, 0) FROM `users` WHERE `userid` = ?', [$who]) === 40000, 'and in no pocket, where somebody could get at it');
$stop = harrow_spend('rise', $ids[61], 1000000, 1, function (): void {
    string_no('Not today.');
});
check($stop === ['ok' => false, 'why' => 'Not today.'] && $one('SELECT `worth` FROM `v4_resident_means` WHERE `userid` = ?', [$ids[61]]) === 2220000 && $adds() && $one("SELECT COUNT(*) FROM `v4_harrow_log` WHERE `who` = ?", [$ids[61]]) === 0, 'if anything that belongs to it cannot be done, none of it is', $stop);
$same('after a rise');

echo "\n# a plot\n";
$t = time();
$db->exec('UPDATE `v4_resident_gangs` SET `kitty` = 0');
$don = function (int $city, int $who) use ($db): void {
    $db->run("INSERT INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `soul`, `party`, `score`, `outof`) VALUES (?, ?, ?, 'blind', 'blind', '', '', 50, 100) ON DUPLICATE KEY UPDATE `userid` = VALUES(`userid`), `ousted` = 0", [$city, turf_week(), $who]);
    hall_state(true);
};
$don(1, $ids[255]);
$don(2, 4);                                              // a player, who is nobody's plotter
$don(3, $ids[280]);                                      // one with nothing put by, who is on nobody's list
$db->insert('v4_firm_staff', ['firm' => $mine, 'userid' => $ids[256], 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);      // on a player's books
$before = $players();
$him(80000000, 10, 80, 20);
harrow_plot_hour($t);
check(harrow_plot() === null, 'nobody plots while it is quiet');
$him(80000000, 25, 700, 70);
$db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `city` = 3');
harrow_plot_hour($t);
check(harrow_plot() === null, 'nor when it is not, and everybody is loyal', harrow_plot());
$db->exec('UPDATE `v4_hall_terms` SET `ousted` = 0 WHERE `city` = 3');
$him(80000000, 25, 700, 20);
harrow_plot_hour($t);
$p = harrow_plot();
$in = $p === null ? [] : harrow_plot_in($p);
$bosses = array_column($in, 'boss');
check($p !== null && count($in) >= 3 && count($in) <= 6 && count(string_free($bosses)) === count($in) && !in_array($ids[256], $bosses, true) && !in_array($ids[41], $bosses, true) && !in_array(4, $bosses, true) && !in_array($D, array_column(array_filter($in, fn (array $m): bool => $m['k'] === 'gang'), 'id'), true), 'three to six get together: residents, and none that a player counts on', $p);
check(in_array('don', array_column($in, 'k'), true) && in_array('gang', array_column($in, 'k'), true) && in_array('man', array_column($in, 'k'), true), 'a Don, a gang, and people with money', array_column($in, 'k'));
check($p['due'] - $t >= 48 * 3600 && $p['due'] - $t < 72 * 3600 && $p['st']['asks'] < 25 && $one("SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `state` = 'plots'") >= count($in) - 1, 'it takes two or three days, and they pay nothing meanwhile');
check(!array_filter($in, fn (array $m): bool => $m['k'] === 'man' && $one('SELECT `worth` FROM `v4_resident_means` WHERE `userid` = ?', [$m['id']]) >= harrow_rich_from()), 'and the money that joins in is not the kind he could never buy: those his own box refuses stay at home', [harrow_rich_from(), $in]);
$again = harrow_plot_pick($p['id'], 25);
check(array_column($again, 'id') === array_column($in, 'id'), 'nothing about who it is was left to luck');
harrow_plot_hour($t + 3600);
check($one('SELECT COUNT(*) FROM `v4_harrow_plots`') === 1, 'one at a time');
$s = harrow_plot_shown();
$known = array_filter($s['in'], fn (array $m): bool => $m['id'] > 0);
$hidden = array_filter($s['in'], fn (array $m): bool => $m['id'] === 0);
check(count($known) === 1 && count($hidden) === count($in) - 1 && array_filter($hidden, fn (array $m): bool => !str_starts_with($m['name'], 'Somebody in ')) === [], 'his ears have one name to begin with', $s['in']);
check(!harrow_plot_deal($p['id'], 'word', array_key_first($hidden), 1)['ok'] && !harrow_plot_deal($p['id'], 'buy', array_key_first($hidden), 1)['ok'] && !harrow_plot_deal($p['id'], 'word', 77, 1)['ok'] && !harrow_plot_deal($p['id'] + 1, 'peace', 0, 1)['ok'] && !harrow_plot_deal($p['id'], 'hang', 1, 1)['ok'], 'and nobody can be sent to a somebody, nor to a plot that is not on');
check(harrow_plot(true) !== null && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'refusal'") === 0, 'the street has heard nothing');

echo "\n# taking it apart\n";
$all = function (array $change) use ($db): array {       // every name is known, and they are who we say
    $p = harrow_plot(true);
    foreach ($p['st']['in'] as $seat => $m) {
        $p['st']['in'][$seat] = ['known' => 1] + $change + $m;
    }
    harrow_plot_keep($p);
    return harrow_plot(true);
};
$p = $all([]);
$gang = array_key_first(array_filter($in, fn (array $m): bool => $m['k'] === 'gang'));
$price = harrow_plot_shown()['in'][$gang]['buy'];
$spent = harrow(true)['spent'];
$r = harrow_plot_deal($p['id'], 'buy', $gang, 1);
check($price > 0 && $r['ok'] && harrow(true)['spent'] === $spent + $price && harrow_plot()['st']['in'][$gang]['out'] === 'bought' && $one("SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `kind` = 'gang' AND `id` = ? AND `state` = 'plots'", [$in[$gang]['id']]) === 0, 'a gang can be bought out of it, at the price it says', [$r, $price]);
check(!harrow_plot_deal($p['id'], 'buy', $gang, 1)['ok'] && !harrow_plot_deal($p['id'], 'word', $gang, 1)['ok'] && harrow(true)['spent'] === $spent + $price, 'once');
$man = array_key_first(array_filter($in, fn (array $m): bool => $m['k'] === 'man'));
$db->exec('UPDATE `v4_resident_means` SET `worth` = 90000000 WHERE `userid` = ?', [$in[$man]['id']]);
$why = harrow_plot_deal($p['id'], 'buy', $man, 1);
check(!$why['ok'] && harrow_plot_shown()['in'][$man]['buy'] === 0 && str_starts_with(harrow_plot_shown(-1)['in'][$man]['why'], 'They are rich enough'), 'the rich cannot be: they have it already', $why);
$db->exec('DELETE FROM `v4_harrow_plots`');
$him(80000000, 25, 700, 20);
$ears = array_map(fn (string $temper): int => harrow_plot_ear(['temper' => $temper, 'loyal' => 20, 'boss' => $ids[0]]), ['nervy', 'cold', 'proud']);
check($ears[0] > $ears[1] && $ears[1] > $ears[2] && $ears[2] >= 5 && $ears[0] <= 90, 'a word is more to the nervous than to the proud', $ears);
harrow_plot_hour($t);
$p = $all(['temper' => 'nervy', 'loyal' => 44]);
$done = $lines = [];
foreach (array_keys($p['st']['in']) as $seat) {
    $r = harrow_plot_deal($p['id'], 'word', $seat, 1);
    $done[] = $r['ok'];
    $lines[] = $r;
    if ($r['ok'] && harrow_plot(true) !== null && harrow_plot()['st']['in'][$seat]['out'] === '') {
        check(!harrow_plot_deal($p['id'], 'word', $seat, 1)['ok'], 'whoever would not listen is not asked twice');
    }
}
$end = harrow_plots_past(1)[0] ?? null;
$left = harrow_plot(true);
check($done[0] && $done[1] && ($left === null ? $end['how'] === 'nothing' && $end['took'] === 0 : count(harrow_plot_in($left)) >= harrow_plot_needs($left)), 'enough of them talked round, and it falls apart the same minute', [$lines, $end]);
if ($left !== null) {
    $db->exec('UPDATE `v4_harrow_payers` SET `loyal` = 80');
    harrow_plot_hour($t + 3700);
}
$end = harrow_plots_past(1)[0] ?? null;
check(harrow_plot(true) === null && $end['how'] === 'nothing' && harrow(true)['vault'] === 80000000 && harrow()['cap_until'] === 0 && $one("SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `state` = 'plots'") === 0, 'it cost him nothing, he has promised nothing, and nobody plots', [$end, harrow()]);
$db->exec('UPDATE `v4_harrow` SET `heat` = 700');
$db->exec("UPDATE `v4_harrow_payers` SET `loyal` = 20");
harrow_plot_hour($t + 2 * 86400);
check(harrow_plot(true) === null, 'and the next is not for days');
harrow_plot_hour($t + 5 * 86400);
check(harrow_plot(true) !== null, 'but it comes');

echo "\n# whoever is no longer who they were\n";
$fresh = function (int $rate, int $heat, int $loyal = 20) use ($db, $him, $t): array {
    $db->exec('DELETE FROM `v4_harrow_plots`');
    $him(80000000, $rate, $heat, $loyal);
    harrow_plot_hour($t);
    return harrow_plot(true);
};
$p = $fresh(25, 700);
$seats = array_map(fn (array $m): string => $m['k'], $p['st']['in']);
$don1 = array_search('don', $seats, true);
$gang = array_search('gang', $seats, true);
$man = array_search('man', $seats, true);
$db->exec('UPDATE `v4_hall_terms` SET `ousted` = 1 WHERE `userid` = ?', [$p['st']['in'][$don1]['id']]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 4', [$p['st']['in'][$gang]['id']]);
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$p['st']['in'][$man]['id']]);
$lost = harrow_plot_lost($p);
check(($lost[$don1] ?? '') === 'gone' && ($lost[$gang] ?? '') === 'gone' && ($lost[$man] ?? '') === 'gone' && count($lost) === 3, 'a Don out of office, a gang with a player in it and somebody who has left are out of it', [$lost, $seats]);
harrow_plot_hour($t + 3600);
$q = harrow_plot(true);
check($q === null ? harrow_plots_past(1)[0]['how'] === 'nothing' : count(harrow_plot_in($q)) === count($seats) - 3, 'within the hour');
$db->exec('UPDATE `v4_hall_terms` SET `ousted` = 0');
$db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 4');
$db->exec('UPDATE `v4_residents` SET `state` = 1');

echo "\n# they get their way\n";
$p = $fresh(25, 700);
$money = fn (): int => $one('SELECT SUM(`saved`) FROM `v4_resident_means`') + $one('SELECT SUM(`kitty`) FROM `v4_resident_gangs`');
$m0 = $money();
$hold = [$db->all('SELECT `gangID`, `gangPRESIDENT` FROM `gangs` ORDER BY `gangID`'), $db->all('SELECT `city`, `userid`, `ousted` FROM `v4_hall_terms` ORDER BY `city`'), $db->all('SELECT `id`, `owner`, `till`, `state` FROM `v4_firms` ORDER BY `id`')];
for ($now = $t + 3600; $now < $p['due']; $now += 3600) {
    harrow_plot_hour($now);
}
check(harrow_plot(true) !== null && harrow(true)['vault'] === 80000000, 'nothing happens before its time');
harrow_plot_hour($now);
$h = harrow(true);
$end = harrow_plots_past(1)[0];
$shared = $money() - $m0;
check(harrow_plot(true) === null && $end['how'] === 'won' && $end['took'] === 20000000 && $h['vault'] === 60000000 && $h['lost'] === 20000000 && $adds(), 'then a quarter of the vault is gone', [$end, $h]);
check($shared >= -50000 && $shared <= 20000000 * MCC_HARROW_LOSS_SHARE / 100, 'they have a little of it at most, and the rest is nobody\'s', $shared);
check($h['cap'] === $p['st']['asks'] && $h['cap_until'] === $now + 7 * 86400 && $h['rate'] === $h['cap'] && $h['rate_was'] === 25 && harrow_rate($now) === $h['cap'] && $h['heat'] <= 150, 'he keeps to what they asked for a week, and the heat drops', $h);
check($one("SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `state` = 'plots'") === 0, 'nobody plots any more');
$db->exec('UPDATE `v4_harrow` SET `rate_at` = 0');
check(harrow_set_rate($h['cap'] + 1, 1) !== null || $now + 7 * 86400 < time(), 'he cannot go back on it');
check($hold === [$db->all('SELECT `gangID`, `gangPRESIDENT` FROM `gangs` ORDER BY `gangID`'), $db->all('SELECT `city`, `userid`, `ousted` FROM `v4_hall_terms` ORDER BY `city`'), $db->all('SELECT `id`, `owner`, `till`, `state` FROM `v4_firms` ORDER BY `id`')], 'no office, gang or company has changed hands, and no till is a dollar the poorer');
$said = (string)$db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'refusal' ORDER BY `id` DESC LIMIT 1");
check($said !== '' && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'refusal'") === 1 && $one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `text` = ?', [$said]) === 1 && array_filter($p['st']['in'], fn (array $m): bool => str_contains($said, $m['name'])) === [], 'the street has heard something, and no names', $said);

echo "\n# he lives on Blackfin Rock\n";
$was = $db->row('SELECT `maxwill`, `will` FROM `users` WHERE `userid` = 1');
$p = $fresh(25, 700);
check(rock_take(1) === null && rock_safe(1) && !rock_safe(4) && rock_take(4) === 'Somebody else has the keys.', 'one of them has the keys, and nobody else can');
$m0 = $money();
for ($now = $t + 3600; $now < $p['due'] + 3600; $now += 3600) {
    harrow_plot_hour(min($now, $p['due']));
}
$h = harrow(true);
$end = harrow_plots_past(1)[0];
check(harrow_plot(true) === null && $end['how'] === 'nothing' && $end['took'] === 0 && $h['vault'] === 80000000 && $h['rate'] === 25 && $h['cap_until'] <= time() && $money() <= $m0 && $adds(), 'the day comes, and they get nothing: not a dollar, and no promise', [$end, $h]);
$said = (string)$db->value("SELECT `line` FROM `v4_power_log` WHERE `kind` = 'refusal' ORDER BY `id` DESC LIMIT 1");
check($said !== '' && !preg_match('/Blackfin|boat|fin\b|fins|swim|shark|island|water/i', $said), 'the street is not told where he lives', $said);
$raid = ['userid' => 1, 'raid_at' => time(), 'raid_told' => 0, 'shut_until' => 0, 'eyes' => 10000, 'till' => 5000];
$them = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
check(racket_raid($raid)[1] === ['dry', 0] && racket_raid($raid)[0]['till'] === 5000, 'the police find nothing');
check(fight_refusal($them(4), $them(1)) !== null && nw_out_of_reach($them(1), time()) !== null && dirt_shielded($them(1), 4) !== null && is_string(minder_bribe(4, 1)) && in_array(bounty_place(4, 1, 1000000), [rock_no(4)], true) && in_array(break_start(4, 1, 0), [rock_no(4)], true), 'nobody can fight them, hire for them, lean on them, buy their guard, price them or break in');
check(rock_leave(1) === null && !rock_safe(1) && harrow()['rock'] === 0, 'and it is over when they leave');
$db->exec('DELETE FROM `v4_deeds` WHERE `owner` = 1');
$db->exec('UPDATE `users` SET `maxwill` = ?, `will` = ? WHERE `userid` = 1', array_values($was));

echo "\n# he gives in, or comes down\n";
$p = $fresh(25, 700);
$said = $hands(3, 'peace', (string)$p['id']);
$h = harrow(true);
check(count(array_filter($said, fn (?array $r): bool => $r !== null && $r['ok'])) === 1 && harrow_plot(true) === null && $h['rate'] === $p['st']['asks'] && $h['vault'] === 80000000 && $h['heat'] <= 120 && $h['cap_until'] > time() + 3 * 86400, 'peace is made once, whoever clicks, and costs him nothing but the rate', [$said, $h]);
$p = $fresh(25, 700);
$asked = $p['st']['asks'];
$db->exec('UPDATE `v4_harrow` SET `rate` = ?', [$p['st']['asks']]);
harrow_plot_hour($t + 3600);
check(harrow_plot(true) === null && harrow_plots_past(1)[0]['how'] === 'down' && harrow(true)['cap_until'] >= $t + 3600 + MCC_HARROW_WORD[1] && harrow()['cap'] === $asked && harrow()['heat'] <= 120 && harrow()['vault'] === 80000000, 'if he comes down by himself there is nothing to plot about, and it is as good as his word: the same as if he had offered', [harrow_plots_past(1), harrow()]);
check(is_string(harrow_set_rate($asked + 1, 1)) && harrow_rate($t + 86400) <= $asked, 'so he cannot have it back the next morning, and come down again the night before every one of them');
$p = $fresh(25, 700);
$stops = implode(' ', harrow_plot_shown()['stops']);
check(str_contains($stops, "Come down to {$p['st']['asks']} percent") && str_contains($stops, 'as your word') && str_contains($stops, 'Get the heat under ' . MCC_HARROW_PLOT_CALM), 'and what would end it says so before he does it', $stops);
$db->exec('DELETE FROM `v4_harrow_plots`');
$him(80000000, 10, 700, 20);
$db->exec('UPDATE `v4_harrow` SET `rate_was` = 25, `rate_at` = ?', [$t - 3600]);
harrow(true);
harrow_plot_hour($t);
$soon = harrow_plot(true);
$db->exec('UPDATE `v4_harrow` SET `rate_at` = ?', [$t - MCC_HARROW_PLOT_LAG - 60]);
harrow(true);
harrow_plot_hour($t);
check($soon === null && harrow_plot(true) !== null, 'when he has just come down nobody begins one over what he asked yesterday; if the city is as hot two days later they do', [$soon, harrow()]);
$db->exec('DELETE FROM `v4_harrow_plots`');
$him(80000000, 25, 700, 20);
$db->exec('UPDATE `v4_harrow` SET `rate_was` = 30, `rate_at` = ?', [$t - 3600]);
harrow(true);
harrow_plot_hour($t);
check(harrow_plot(true) !== null, 'and to come down to what is still too much does not help');

echo "\n# open refusal\n";
$p = $fresh(30, 700);
$db->exec("UPDATE `v4_harrow_payers` SET `state` = 'refuses', `loyal` = 10 WHERE `kind` = 'man' AND `id` BETWEEN ? AND ? AND `state` <> 'plots'", [$ids[60], $ids[99]]);
$db->exec('UPDATE `v4_harrow` SET `heat` = 900');
harrow_plot_hour($t + 3600);
$q = harrow_plot(true);
$h = harrow(true);
check($q !== null && $q['id'] === $p['id'] && $q['st']['kind'] === 'strike' && $h['strike'] === $q['due'] && $h['strike'] <= $t + 3600 + 72 * 3600 && $h['strike'] >= $t + 3600 + 48 * 3600, 'a plot comes out into the open when the heat is high enough, for three days at most', [$q, $h]);
check(harrow_street_pays() === 25 && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'refusal' AND `at` >= ?", [$t]) >= 3, 'most pay nothing, and everybody knows');
$all([]);
check(!harrow_plot_deal($q['id'], 'word', 1, 1)['ok'] && !harrow_plot_deal($q['id'], 'buy', 1, 1)['ok'] && harrow_plot_shown()['kind'] === 'strike', 'it is past talking to one or two of them');
for ($now = $t + 7200; $now < $q['due']; $now += 3600) {
    harrow_plot_hour($now);
}
harrow_plot_hour($now);
$h = harrow(true);
check(harrow_plot(true) === null && harrow_plots_past(1)[0]['how'] === 'struck' && $h['strike'] === 0 && $h['vault'] === 60000000 && $h['rate'] === $q['st']['asks'] && $h['heat'] <= 150 && $adds(), 'it ends the same way, by itself', [$h, harrow_plots_past(1)]);
check($one("SELECT COUNT(*) FROM `v4_harrow_payers` WHERE `state` IN ('plots', 'refuses')") === 0, 'and everybody pays again');
$p = $fresh(30, 900);
check($p !== null && $p['st']['kind'] === 'strike', 'it can begin in the open');
$db->exec('UPDATE `v4_harrow` SET `rate` = 8');
harrow_plot_hour($t + 3600);
$h = harrow(true);
check(harrow_plot(true) === null && $h['strike'] === 0 && $h['vault'] === 80000000 && $h['cap'] === $p['st']['asks'] && $h['rate'] === 8 && $h['cap_until'] > $t + 86400, 'and is over the hour he comes down, with nothing lost but his word', $h);

echo "\n# when nobody was there\n";
$p = $fresh(25, 700);
harrow_plot_hour($t + 9 * 86400);
$q = harrow_plot(true);
check($q !== null && $q['due'] >= $p['due'] + 8 * 86400 && $q['due'] <= $p['due'] + 9 * 86400 && harrow(true)['vault'] === 80000000, 'nine days that nobody lived through do not bring it any nearer', [$p['due'] - $t, ($q['due'] ?? 0) - $t]);
for ($now = $t + 9 * 86400 + 3600; $now < $q['due'] + 3600; $now += 3600) {
    harrow_plot_hour($now);
}
check(harrow_plot(true) === null && harrow_plots_past(1)[0]['how'] === 'won', 'and after them it goes on');

echo "\n# a hard month\n";
$db->exec('DELETE FROM `v4_harrow_plots`');
$him(80000000, 30, 80, 20);
$seen = [];
$worst = 0;
for ($h = 1; $h <= 30 * 24; $h++) {
    $db->exec('UPDATE `v4_harrow` SET `heat_at` = ?', [$t + $h * 3600 - 3600]);
    if (harrow(true)['cap_until'] <= $t + $h * 3600 && harrow()['rate'] < 30) {              // he learns nothing
        $db->exec('UPDATE `v4_harrow` SET `rate` = 30');
    }
    harrow_heat_step($t + $h * 3600);
    harrow_plot_hour($t + $h * 3600);
    $worst = max($worst, harrow(true)['heat']);
}
$past = harrow_plots_past(50);
$gaps = [];
foreach ($past as $i => $x) {
    isset($past[$i + 1]) && $gaps[] = $x['began'] - $past[$i + 1]['ended'];
}
check(count($past) >= 2 && count($past) <= 5 && min($gaps) >= MCC_HARROW_PLOT_REST && array_filter($past, fn (array $x): bool => $x['ended'] - $x['began'] > 7 * 86400) === [], 'whoever will not learn is beaten two to five times in a month, and each time it mends', [array_column($past, 'how'), $gaps, $worst]);
check($adds() && harrow()['vault'] < 80000000, 'and is the poorer for it', harrow());

echo "\n# the round itself\n";
$db->exec('DELETE FROM `v4_harrow_plots`');
$him(80000000, 25, 750, 20);
$db->exec('UPDATE `v4_harrow` SET `heat_at` = ?', [time() - 3700]);
$m = ['harrow_found' => time()];
check(harrow_step($m) === 'hour' && harrow_plot(true) !== null, 'the residents\' own round begins one, in the hour');
$q0 = $db->num_queries;
harrow_plot_goes(harrow_plot(), time() + 3600);
check($db->num_queries - $q0 <= 40, 'and an hour of it is no more than forty questions', $db->num_queries - $q0);

echo "\n# to end with\n";
$log = trim((string)file_get_contents($errors));
unlink($errors);
check($log === '', 'nothing went wrong on the way that only the log knows of', $log);
echo "\n# the HCCI\n";
$him(200000000, 25, 700, 10);
$db->exec('DELETE FROM `v4_harrow_plots`');
$db->exec('UPDATE `v4_harrow_hcci` SET `grade` = 0, `day` = 0, `jobs` = 0, `named` = 0, `held` = 0, `lost` = 0');
$db->exec("UPDATE `users` SET `jail` = 0, `hospital` = 0 WHERE `user_level` = 0 AND {$theirs}");
harrow_plot(true);
harrow_plot_hour(time());
$p = harrow_plot(true);
$seats = $p === null ? [] : array_keys(harrow_plot_in($p));
$hidden = array_values(array_filter($seats, fn (int $s): bool => $p['st']['in'][$s]['known'] > time()));
check(count($hidden) >= 2 && !harrow_plot_deal($p['id'], 'name', $hidden[0], 1)['ok'] && !hcci_grow(2, 1)['ok'] && !hcci_grow(4, 1)['ok'] && !hcci_grow(0, 1)['ok'] && harrow(true)['spent'] === 0, 'without one there is nobody to send, and it is not built from the roof down');
check(hcci_grow(1, 1)['ok'] && !hcci_grow(1, 1)['ok'] && hcci_grow(2, 1)['ok'] && hcci_grow(3, 1)['ok'] && !hcci_grow(4, 1)['ok'] && harrow(true)['spent'] === 26000000 && $adds() && hcci()['left'] === 10, 'it grows a step at a time, out of the vault', hcci());
$r = harrow_plot_deal($p['id'], 'arrest', $hidden[0], 1);
check(!$r['ok'] && hcci()['left'] === 10, 'nobody is arrested without a name', $r);
$r = harrow_plot_deal($p['id'], 'name', $hidden[0], 1);
$m = harrow_plot(true)['st']['in'][$hidden[0]];
check($r['ok'] && $m['known'] <= time() && str_contains($r['line'], $m['name']) && hcci()['left'] === 9 && hcci()['named'] === 1 && harrow(true)['spent'] === 26100000 && !harrow_plot_deal($p['id'], 'name', $hidden[0], 1)['ok'] && hcci()['left'] === 9, 'now there is one, once', [$r, hcci()]);
$who = $m['k'] === 'gang' ? $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$m['id']]) : $m['id'];
for ($i = 0; $i < 9 && harrow_plot(true)['st']['in'][$hidden[0]]['out'] === ''; $i++) {
    $r = harrow_plot_deal($p['id'], 'arrest', $hidden[0], 1);
}
$c = hcci();
check($r['ok'] && harrow_plot(true)['st']['in'][$hidden[0]]['out'] === 'held' && $one('SELECT `jail` FROM `users` WHERE `userid` = ?', [$who]) === 36 * 60 && $c['held'] === 1 && $c['lost'] === $i - 1 && $c['left'] === 9 - $i && $adds() && harrow()['spent'] === 26100000 + 250000 * $i && $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'held'") === 1, 'and then they are in a cell, and the street has seen a car', [$r, $c, $i]);
check(!harrow_plot_deal($p['id'], 'arrest', $hidden[0], 1)['ok'], 'nobody is arrested twice');
$db->exec('UPDATE `v4_harrow_hcci` SET `jobs` = 10');
check(!harrow_plot_deal($p['id'], 'name', $hidden[1], 1)['ok'] && !harrow_plot_deal($p['id'], 'arrest', array_values(array_diff($seats, $hidden))[0], 1)['ok'], 'ten in a day, and no more');
$n = 0;
while (($p2 = harrow_plot(true)) !== null && $n++ < 60) {
    $db->exec('UPDATE `v4_harrow_hcci` SET `jobs` = 0');
    $seat = array_key_first(harrow_plot_in($p2));
    $r = harrow_plot_deal($p2['id'], $p2['st']['in'][$seat]['known'] > time() ? 'name' : 'arrest', $seat, 1);
    if (!$r['ok']) {
        break;
    }
}
check($p2 === null && $one("SELECT COUNT(*) FROM `v4_harrow_plots` WHERE `how` = 'nothing' AND `took` = 0") === 1 && harrow(true)['cap_until'] <= time() && $adds(), 'when enough of them are inside, it is over, and he has promised nothing', [$r, $n]);
$same('after all of it');
check($one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `saved` < 0 OR `worth` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_resident_gangs` WHERE `kitty` < 0') === 0 && $one('SELECT COUNT(*) FROM `v4_firms` WHERE `till` < 0') === 0, 'and nothing is below nothing');
echo "\n" . ($failed === 0 ? 'all good' : "{$failed} failed") . "\n";
exit($failed === 0 ? 0 : 1);
