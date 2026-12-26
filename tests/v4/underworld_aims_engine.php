<?php
/**
 * LMCodes: what the big gangs want, how they go about it, what becomes of it, and who is left out of it.
 * tests/v4/underworld_aims.py runs this against a fresh game:  php tests/v4/underworld_aims_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/underworld_base.php';
[$a, $b, $c, $d, $small] = uw_test_city([[1, 16, 900000], [1, 14, 900000], [2, 12, 900000], [3, 11, 900000], [4, 5, 5000]]);
$GLOBALS['mcc_uw_think'] = [];
$heard = [];
foreach (['plan_won', 'plan_lost', 'war_won', 'war_lost'] as $w) {
    uw_heard($w, function (array $x) use (&$heard, $w): void { $heard[] = [$w, (int)$x['gang'], (int)($x['other'] ?? 0)]; });
}

/** Nothing under way, nobody owed anything, and every gang as it was. */
function clean(): void
{
    global $db, $heard, $a, $b, $c, $d;
    foreach (['v4_uw_plans', 'v4_pacts', 'gangwars', 'v4_wars', 'v3_turf', 'v4_big_covers', 'v4_big_jobs', 'applications', 'v4_king_patrons'] as $t) {
        $db->exec("DELETE FROM `{$t}`");
    }
    $db->exec("UPDATE `v4_resident_gangs` SET `foe` = 0, `foe_why` = '', `feud` = 0, `kitty` = 900000, `turf` = 0, `week` = ?", [turf_week()]);
    $db->exec("UPDATE `v4_uw_gangs` SET `arms` = 0, `arms_until` = 0, `grip` = 60, `st` = '{}'");
    $db->exec('UPDATE `gangs` SET `gangRESPECT` = 1000 WHERE `gangID` IN (?, ?, ?, ?)', [$a, $b, $c, $d]);
    $db->exec("UPDATE `v4_firms` SET `till` = 900000, `state` = 'open'");
    $db->exec('UPDATE `users` SET `gang` = 0 WHERE `userid` = 3');
    $db->exec("UPDATE `v4_residents` SET `temper` = 'cold'");
    unset($GLOBALS['mcc_uw_dice']);
    $heard = [];
}

/** A gang thinks, as if everything it was waiting for had had its time. */
function think(int $gang, bool $late = false): ?array
{
    global $db;
    $now = time();
    $p = uw_plan($gang);
    if ($p !== null) {
        $p['st'] = ['from' => $now - 10, 'last' => 0, 'seen' => $now] + $p['st'];
        $db->exec('UPDATE `v4_uw_plans` SET `st` = ?, `due` = ? WHERE `id` = ?', [uw_pack($p['st']), $late ? $now - 5 : $now + 86400, $p['id']]);
    }
    uw_gangs(true);
    uw_aim_turn(uw_gang($gang), $now);
    return uw_plan($gang);
}

/** Until it is past $stage, or over. The stages it went through. */
function until(int $gang, string $stage, int $most = 60): array
{
    $been = [];
    for ($i = 0; $i < $most && ($p = uw_plan($gang)) !== null; $i++) {
        $s = uw_aim_stage($p);
        end($been) === $s || $been[] = $s;
        if ($s === $stage) {
            break;
        }
        think($gang, $i % 12 === 11);
    }
    return $been;
}

/** Put a plan at a stage, with what it would have by then. */
function at(int $gang, string $stage, array $st = [], int $tries = 0): void
{
    global $db;
    $p = uw_plan($gang);
    $p['stage'] = (int)array_search($stage, MCC_UW_AIMS[$p['aim']], true);
    $p['tries'] = $tries;
    $p['st'] = $st + $p['st'];
    uw_plan_keep($p);
}

function all_money(): int
{
    global $db;
    return (int)$db->value('SELECT (SELECT SUM(`money` + `bankmoney`) FROM `users`) + (SELECT SUM(`kitty`) FROM `v4_resident_gangs`) + (SELECT SUM(`till`) FROM `v4_firms`) + (SELECT SUM(`gangMONEY`) FROM `gangs`) + (SELECT COALESCE(SUM(`held_a` + `held_b` + `held_d`), 0) FROM `v4_pacts`)')
        - (int)$db->value("SELECT COALESCE(SUM(`money`), 0) FROM `v4_resident_book` WHERE `kind` = 'living'");           // spent the same day, and written down
}

function last_plan(int $gang): array
{
    global $db;
    return uw_plan_row($db->row('SELECT * FROM `v4_uw_plans` WHERE `gang` = ? ORDER BY `id` DESC LIMIT 1', [$gang]) + ['slot' => 0]);
}

/** What the city was told of what they want. That two of them made friends on the way is another matter, and may be told or not. */
function open_lines(): array
{
    global $db;
    return array_column($db->all("SELECT `line` FROM `v4_uw_log` WHERE `open` > 0 AND `kind` NOT IN ('friend', 'foe') ORDER BY `id`"), 'line');
}

function covers(int $gang): int
{
    global $db;
    return (int)$db->value('SELECT COUNT(*) FROM `v4_big_covers` WHERE `gang` = ?', [$gang], 0);
}

function pays(int $firm, int $gang): void
{
    global $db;
    $db->transaction(fn () => big_cover_put(big_firm($firm), big_gangs($gang)[$gang], MCC_BIG_RATE[0] + 1, MCC_BIG_FEAR));
}

// companies of residents: six in Harrow Cross, and four more elsewhere
firm_world();
$db->exec("DELETE FROM `v4_firms`");
$owners = array_map('intval', array_column($db->all('SELECT `r`.`userid` FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 ORDER BY `r`.`userid` LIMIT 12'), 'userid'));
$firm = [];
foreach (['garage', 'laundry', 'press', 'laundry', 'garage', 'press', 'laundry', 'laundry', 'garage', 'press'] as $i => $kind) {
    $db->exec('UPDATE `users` SET `level` = 40, `money` = 9000000 WHERE `userid` = ?', [$owners[$i]]);
    $f = firm_open($owners[$i], $kind, 'Number ' . ['One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten'][$i]);
    $firm[] = (int)$f['id'];
    $db->exec('UPDATE `v4_firms` SET `npc` = 1, `city` = ?, `till` = 900000, `opened` = ? WHERE `id` = ?', [$i < 6 ? 1 : 2 + $i % 2, time() - 20 * 86400, $f['id']]);
    $db->exec('UPDATE `users` SET `money` = 50000 WHERE `userid` = ?', [$owners[$i]]);
}

echo "# the words\n";
$words = require 'engine/underworld/aims.php';
$code = (string)file_get_contents('engine/mods/UnderworldAims.php');
$bad = array_filter($words, fn (array $l): bool => !$l || preg_grep('/[^\x20-\x7e]/', $l) || max(array_map('strlen', $l)) > 220);
check(!$bad, 'plain words, and none too long', array_keys($bad));
preg_match_all("/'((?:done|did|fail|again|end|heard|open|diary|flow)_[a-z_]+|even|alone|war_why)'/", $code, $m);
$need = array_unique($m[1]);
foreach (MCC_UW_AIMS as $aim => $all) {
    $need = [...$need, "title_{$aim}", "want_{$aim}", "won_{$aim}", "open_{$aim}", "rumour_{$aim}", "late_rumour_{$aim}", "done_look_{$aim}", "fail_hold_{$aim}", ...array_map(fn (string $s): string => "stage_{$s}", $all), ...array_map(fn (string $s): string => "late_{$s}", $all)];
}
foreach (array_keys(MCC_FIRMS) as $k) {
    $need[] = "kinds_{$k}";
}
check(!array_diff($need, array_keys($words)), 'and there are some for everything that can happen', array_values(array_diff($need, array_keys($words))));
$told = array_filter($words, fn (string $k): bool => str_starts_with($k, 'open_') && $k !== 'open_lost', ARRAY_FILTER_USE_KEY);
check(min(array_map('count', $told)) >= 4 && count($words['open_lost']) >= 6, 'enough of them not to be heard twice in a week');
check(!preg_grep('/\{(other|city|trade|friend|shop)\}/', [...$words['open_lost'], ...array_merge(...array_values(array_filter($words, fn (string $k): bool => str_contains($k, 'rumour_'), ARRAY_FILTER_USE_KEY)))]), 'what is guessed, and what is said of a plan that failed, has nobody and nowhere in it');
check(!preg_grep('/\{(gang|other)\}/', [...$words['open_lean'], ...$words['open_lean_trade']]), 'and when shops change hands nobody says into whose');

echo "# a city, from the first day to the last\n";
clean();
$GLOBALS['mcc_uw_dice'] = 1;
foreach ([0, 1, 2, 3] as $i) {
    pays($firm[$i], $b);
}
turf_add(1, $b, 20);
$was = all_money();
$no = uw_plan_start($a, 'city', ['city' => 1], time());
$p = uw_plan($a);
check($no === null && $p['aim'] === 'city' && $p['city'] === 1 && $p['target'] === $b && $p['stage'] === 0 && $p['score'] === 50, 'they want the city, from whoever has it', $no ?? $p);
check($p['due'] > time() + 3600 && $p['why'] !== '' && count($p['st']['hist']) === 1, 'with a reason, and a day by which to have looked round');
$s = uw_plan_shown($p);
check(str_contains($s['want'], city_name(1)) && str_contains($s['want'], 'Lantern Row') && array_column($s['stages'], 1) === ['now', 'next', 'next', 'next', 'next', 'next'] && $s['stage'] === 'Look round' && $s['history'][0][1] === $p['why'], 'the owner sees all of it', $s);
$r = uw_rumour($p);
check(str_contains($r, 'Pewter Row') && !str_contains($r, 'Lantern') && !str_contains($r, city_name(1)) && $r === uw_rumour($p), 'the city sees that there is something', $r);
check(uw_aim_turn(uw_gang($a), time()) === false && uw_plan($a)['stage'] === 0, 'nothing is done before its time');
$lines = count(open_lines());
$been = until($a, 'lean');
check(end($been) === 'lean' && $been[0] === 'look' && in_array('money', $been, true), 'they look, they ask a friend, they get the money together', $been);
$g = uw_gang($a);
check($g['arms'] >= 30 && $g['arms_until'] > time() && $g['kitty'] < 900000, 'and have bought what they need out of the kitty', $g);
check(all_money() === $was, 'the money is in a till now, and none has been made or lost', all_money() - $was);
$met = fn (): array => array_column($db->all("SELECT `line` FROM `v4_uw_log` WHERE `kind` = 'friend' AND `open` > 0"), 'line');      // who shook hands with whom may be known, and is UnderworldTable.php's to tell
$gang = fn (): array => array_values(array_diff(array_slice(open_lines(), $lines), $met()));
check(!preg_grep('/' . preg_quote(city_name(1), '/') . '|first in|envelope/i', $met()), 'a friend they made says nothing of what for', $met());
check($gang() === [], 'nobody has heard a word of it', $gang());
$been = until($a, 'hold');
check(end($been) === 'hold' && covers($a) >= 2, 'then a door at a time', [$been, covers($a), covers($b)]);
check(!preg_grep('/Pewter|Lantern/', $gang()), 'the city sees shops change hands, and not whose hands', $gang());
check(array_key_first(uw_aim_order(uw_aim_towns(1)[1])) === $a, 'until they are first there', uw_aim_order(uw_aim_towns(1)[1]));
$GLOBALS['mcc_uw_dice'] = 100;
think($a);
$p = last_plan($a);
check(uw_plan($a) === null && $p['how'] === 'won' && $p['ended'] > 0 && $heard === [['plan_won', $a, 0]], 'and when it has lasted, it is theirs', [$p['how'], $heard]);
check(count(preg_grep('/Pewter Row/', $gang())) === 1 && str_contains(implode(' ', $gang()), city_name(1)), 'now the city may know', $gang());
check(all_money() === $was, 'all of it still there', all_money() - $was);
check(!uw_plan_end($a, 'lost', 'again', time()) && think($a) === null, 'it is over once, and they rest before the next');

echo "# a war over it, and what comes of losing one\n";
clean();
pays($firm[0], $b);
turf_add(1, $b, 60);
uw_plan_start($a, 'city', ['city' => 1], time());
at($a, 'lean');
$GLOBALS['mcc_uw_dice'] = 100;
for ($i = 0; $i < 12 && uw_aim_stage(uw_plan($a)) === 'lean'; $i++) {
    think($a);
}
check(uw_aim_stage(uw_plan($a)) === 'war', 'when nobody will be leaned on, there is the other way', uw_plan($a));
think($a);
$w = (int)$db->value('SELECT `warID` FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$a, $b], 0);
check($w > 0 && uw_plan($a)['st']['war'] === $w, 'a war by the ordinary door', uw_plan($a)['st']);
$db->exec("DELETE FROM `v4_uw_marks` WHERE `key` = 'wars'");
$db->exec("INSERT INTO `v4_uw_marks` (`key`, `next`, `st`) VALUES ('wars', 0, '{}')");
$st = [];
uw_wars_clock($st, time());
check($st['on'] === [$w] && $heard === [], 'the clock has seen it begin, and says nothing', $st);
think($a);
check(uw_aim_stage(uw_plan($a)) === 'war', 'they wait for the end of it');
$db->exec('DELETE FROM `gangwars`');
$db->exec("UPDATE `v4_wars` SET `state` = 'b', `ended` = ? WHERE `id` = ?", [time(), $w]);
uw_wars_clock($st, time());
check($heard === [['war_won', $b, $a], ['war_lost', $a, $b]] && $st['on'] === [], 'each of them is told once how it ended', [$heard, $st]);
uw_wars_clock($st, time());
check(count($heard) === 2 && uw_unpack($db->value("SELECT `st` FROM `v4_uw_marks` WHERE `key` = 'wars'"))['last'] === $w, 'and once only', $heard);
check(uw_gang($a)['st']['aim']['hurt'][0] === $b, 'the loser remembers who it was');
$p = think($a);
check($p !== null && $p['aim'] === 'revenge' && $p['target'] === $b && $p['stage'] === 0 && $p['tries'] === 1 && $p['score'] < 50, 'they wanted a city. Now they want something else', $p);
check(count($p['st']['hist']) >= 5 && str_contains($p['why'], 'Lantern Row'), 'and can say why', $p['why']);

echo "# a score to settle\n";
$db->exec("UPDATE `v4_wars` SET `ended` = `ended` - 30 * 86400, `started` = `started` - 30 * 86400");
at($a, 'war', ['war' => 0]);
think($a);
$w = (int)$db->value('SELECT `warID` FROM `gangwars`', [], 0);
check($w > 0, 'they go back for more', uw_plan($a));
$db->exec('DELETE FROM `gangwars`');
$db->exec("UPDATE `v4_wars` SET `state` = 'a', `ended` = ? WHERE `id` = ?", [time(), $w]);
pays($firm[1], $b);
$before = covers($a);
$GLOBALS['mcc_uw_dice'] = 1;
until($a, 'none', 8);
check(last_plan($a)['how'] === 'won' && covers($a) > $before && in_array(['plan_won', $a, 0], $heard, true), 'they win it, and one or two of the shops come with it', [last_plan($a), covers($a)]);
check(!isset(uw_gang($a)['st']['aim']['hurt']), 'and it is settled');
// they went to war over something and lost it. Nobody may declare on the same gang again for a fortnight, and whoever wants to pay it back waits for that
clean();
$db->exec("INSERT INTO `v4_wars` (`a`, `b`, `a_name`, `b_name`, `state`, `how`, `started`, `ends`, `ended`) VALUES (?, ?, 'x', 'y', 'b', 'time', ?, ?, ?)", [$a, $b, time() - 9 * 86400, time() - 4 * 86400, time() - 4 * 86400]);
uw_plan_start($a, 'revenge', ['target' => $b], time());
at($a, 'war', ['vault' => 'no'], 1);
for ($i = 0; $i < 4; $i++) {
    think($a);
}
$p = uw_plan($a);
$p !== null && uw_aim_turn(uw_gang($a), time());
$p = uw_plan($a);
check($p !== null && uw_aim_stage($p) === 'war' && $p['tries'] === 1 && $p['due'] > time() + 10 * 86400 && $p['due'] <= time() + 12 * 86400, 'whoever lost the war they began waits until they may begin another, and no longer', $p ?? last_plan($a));
$db->exec("UPDATE `v4_wars` SET `ended` = `ended` - 11 * 86400, `started` = `started` - 11 * 86400");
think($a);
check((int)$db->value('SELECT COUNT(*) FROM `gangwars` WHERE `warDECLARER` = ? AND `warDECLARED` = ?', [$a, $b]) === 1, 'and then does', uw_plan($a));
// two of their shops, and a war that cannot be had: that is not less than no shops at all
clean();
uw_plan_start($a, 'revenge', ['target' => $b], time());
at($a, 'lean', ['hurt' => 2], 1);
$db->exec('UPDATE `gangs` SET `gangMONEY` = 60000 WHERE `gangID` = ?', [$b]);
think($a);
$j = uw_plan($a)['st']['job'] ?? 0;
check($j > 0 && $db->value('SELECT `kind` FROM `v4_big_jobs` WHERE `id` = ?', [$j]) === 'vault', 'whoever has had two of their shops thinks of the vault too, the second time', uw_plan($a));
clean();
$db->exec("UPDATE `v4_resident_gangs` SET `foe` = ?, `foe_why` = 'gate' WHERE `gang` = ?", [$b, $c]);
uw_gangs(true);
check(uw_plan_start($c, 'revenge', [], time()) === null && uw_plan($c)['target'] === $b, 'whoever shut the gate on them will do for a reason too');
$db->exec('UPDATE `gangs` SET `gangMONEY` = 60000 WHERE `gangID` = ?', [$b]);
at($c, 'lean', [], 1);
think($c);
$j = uw_plan($c)['st']['job'] ?? 0;
check($j > 0 && $db->value('SELECT `kind` FROM `v4_big_jobs` WHERE `id` = ?', [$j]) === 'vault', 'the second time they think of the vault', uw_plan($c)['st']);
$db->exec("UPDATE `v4_big_jobs` SET `state` = 'won' WHERE `id` = ?", [$j]);
think($c);
check(uw_aim_stage(uw_plan($c)) !== 'lean' && (uw_plan($c)['st']['hurt'] ?? 0) >= 3, 'which is a way of being even', uw_plan($c));
uw_happened('peace', ['gangs' => [$b, $c]]);
check(uw_plan($c) === null && last_plan($c)['how'] === 'left', 'and a peace is the end of it');

clean();
pays($firm[0], $b);
turf_add(1, $b, 60);
uw_plan_start($a, 'city', ['city' => 1], time());
at($a, 'war', ['war' => 0]);
uw_plan($a)['target'] === $b || $db->exec('UPDATE `v4_uw_plans` SET `target` = ? WHERE `gang` = ? AND `slot` IS NOT NULL', [$b, $a]);
$db->run("REPLACE INTO `v4_uw_ties` (`a`, `b`, `kind`, `trust`, `since`, `why`) VALUES (?, ?, 'friend', 80, ?, '')", [min($a, $b), max($a, $b), time()]);
check(isset(uw_pals($a)[$b]), 'say they are friends by now');
think($a);
check((int)$db->value('SELECT COUNT(*) FROM `gangwars`') === 0, 'nobody goes to war with a friend because of a plan', uw_plan($a));
$db->exec('DELETE FROM `v4_uw_ties`');

echo "# a trade\n";
clean();
$GLOBALS['mcc_uw_dice'] = 1;
foreach ([1, 3] as $i) {
    pays($firm[$i], $c);
}
check(uw_plan_start($a, 'trade', ['trade' => 'laundry'], time()) === null && uw_plan($a)['st']['goal'] >= 2 && uw_plan($a)['target'] === $c, 'one kind of company, wherever they are', uw_plan($a));
$lines = count(open_lines());
$been = until($a, 'hold');
check($been === ['look', 'money', 'call', 'hold'] || $been === ['look', 'money', 'call', 'lean', 'hold'], 'those who pay nobody first, and then the others', $been);
check((uw_aim_trade('laundry')['by'][$a] ?? 0) >= uw_plan($a)['st']['goal'], 'until enough of them pay', uw_aim_trade('laundry'));
$GLOBALS['mcc_uw_dice'] = 100;
think($a);
check(last_plan($a)['how'] === 'won' && str_contains(implode(' ', $gang()), 'laundries'), 'and that is a trade', [last_plan($a)['how'], $gang()]);
clean();
$GLOBALS['mcc_uw_dice'] = 1;
foreach ([1, 3, 6] as $i) {
    pays($firm[$i], $a);
}
uw_plan_start($a, 'trade', ['trade' => 'garage', 'target' => $b], time());
pays($firm[0], $a);
pays($firm[4], $a);
at($a, 'hold', ['goal' => 2, 'got' => 2]);
$p = uw_plan($a);
$p['st'] = ['from' => time() + 86400, 'last' => 0] + $p['st'];
uw_plan_keep($p);
uw_aim_turn(uw_gang($a), time());
check(covers($b) === 1 && covers($a) === 4 && uw_plan($a)['st']['got'] === 1, 'whoever had it before may come for it, while it is new', [covers($a), covers($b)]);
$db->exec('DELETE FROM `v4_big_covers` WHERE `gang` = ?', [$a]);
$GLOBALS['mcc_uw_dice'] = 100;
$p = think($a, true);
check($p !== null && $p['aim'] === 'trade' && $p['trade'] !== 'garage' && $p['tries'] === 1 && $p['stage'] === 0, 'what does not last is given up for another', $p);
check(str_contains($p['why'], 'garages') || str_contains($p['why'], uw_line('aims', "kinds_{$p['trade']}", '')), 'for a reason', $p['why']);

echo "# to be spoken of\n";
clean();
$GLOBALS['mcc_uw_dice'] = 1;
$was = all_money();
uw_plan_start($d, 'name', [], time());
$been = until($d, 'job');
check(end($been) === 'job', 'they look at themselves, and count the money', $been);
think($d);
$j = uw_plan($d)['st']['job'] ?? 0;
check($j > 0 && $db->value('SELECT `kind` FROM `v4_big_jobs` WHERE `id` = ?', [$j]) === 'till', 'something large, by the ordinary way of doing it', uw_plan($d)['st']);
$db->exec("UPDATE `v4_big_jobs` SET `state` = 'lost' WHERE `id` = ?", [$j]);
think($d);
check(uw_aim_stage(uw_plan($d)) === 'job' && uw_plan($d)['tries'] === 1 && empty(uw_plan($d)['st']['job']), 'if it goes wrong they try something else', uw_plan($d));
for ($i = 0; $i < 3; $i++) {                                                         // whoever pays or does not turn up is not the end of it, three times
    think($d);
    $db->exec("UPDATE `v4_big_jobs` SET `state` = 'off' WHERE `state` = 'plan'");
}
$db->exec('DELETE FROM `v4_big_jobs`');
$db->exec("INSERT INTO `v4_big_jobs` (`kind`, `city`, `gang`, `gang_name`, `target`, `name`, `leader`, `at`, `due`, `state`, `took`) VALUES ('till', 1, ?, '', ?, 'Number One', 0, ?, ?, 'won', 5000)", [$d, $firm[0], time(), time()]);
at($d, 'job', ['job' => (int)$db->value('SELECT MAX(`id`) FROM `v4_big_jobs`')]);
think($d);
check(uw_aim_stage(uw_plan($d)) === 'gift', 'one that goes well is told all round', uw_plan($d));
$kitty = uw_gang($d)['kitty'];
$db->exec('UPDATE `v4_firms` SET `till` = 100 WHERE `id` = ?', [$firm[7]]);
$was = all_money();
think($d);
$gave = $kitty - uw_gang($d)['kitty'];
check(uw_aim_stage(uw_plan($d)) === 'hold' && $gave > 0 && (int)$db->value('SELECT SUM(`till`) FROM `v4_firms`') === 9 * 900000 + 100 + $gave, 'and then a kindness, into a till', $gave);
check(all_money() === $was, 'out of the kitty, and not a coin more');
think($d);
check(last_plan($d)['how'] === 'won', 'they are spoken of', last_plan($d));

echo "# the head of the table\n";
clean();
$GLOBALS['mcc_uw_dice'] = 1;
$was = all_money();
uw_plan_start($a, 'chair', [], time());
$been = until($a, 'help', 90);
check(end($been) === 'help' && count(uw_aim_friends($a)) >= 1, 'it begins with a friend', $been);
$db->exec('UPDATE `v4_resident_gangs` SET `broke` = 2, `kitty` = 50 WHERE `gang` = ?', [$d]);
$was = all_money();
think($a);
check(uw_gang($d)['kitty'] > 50 && uw_aim_stage(uw_plan($a)) === 'table', 'then somebody else\'s rent', uw_gang($d));
check(all_money() === $was, 'from one kitty into the other', all_money() - $was);
until($a, 'none', 90);
check(in_array(last_plan($a)['how'], ['won', 'lost'], true) && uw_plan($a) === null, 'and it ends, one way or the other', last_plan($a));

echo "# who is left out of it\n";
clean();
$theirs = $db->insert('gangs', ['gangNAME' => 'The Players', 'gangDESC' => '', 'gangPREF' => 'PL', 'gangPRESIDENT' => 3, 'gangVICEPRES' => 3, 'gangCAPACITY' => 5, 'gangRESPECT' => 100, 'gangAMENT' => '']);
check(uw_plan_start($theirs, 'name', [], time()) !== null && uw_plan_start($a, 'revenge', ['target' => $theirs], time()) !== null && uw_plan_start($a, 'city', ['target' => $theirs, 'city' => 1], time()) !== null, 'a gang of players plans nothing here, and nobody plans against it');
$boss = uw_gang($b)['boss'];
$GLOBALS['mcc_uw_dice'] = 1;
foreach ([
    'a player in it' => [['UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$b]], ['UPDATE `users` SET `gang` = 0 WHERE `userid` = 3', []]],
    'a player who has asked' => [["INSERT INTO `applications` (`appUSER`, `appGANG`, `appTEXT`) VALUES (3, ?, 'x')", [$b]], ['DELETE FROM `applications`', []]],
    'a player behind the president' => [['INSERT INTO `v4_king_patrons` (`climber`, `userid`) VALUES (?, 3)', [$boss]], ['DELETE FROM `v4_king_patrons`', []]],
    'a treaty with a gang of players' => [["INSERT INTO `v4_pacts` (`a`, `b`, `a_name`, `b_name`, `state`, `terms`, `signed`) VALUES (?, ?, 'x', 'y', 'on', 'peace', 1)", [$b, $theirs]], ['DELETE FROM `v4_pacts`', []]],
] as $what => [$in, $out]) {
    clean();
    $GLOBALS['mcc_uw_dice'] = 1;
    foreach ([0, 1, 2] as $i) {
        pays($firm[$i], $b);
    }
    turf_add(1, $b, 30);
    uw_plan_start($a, 'city', ['city' => 1, 'target' => $b], time());
    at($a, 'lean', ['friend' => $b]);
    $db->run(...$in);
    $kitty = uw_gang($b)['kitty'];
    $turf = $db->value('SELECT `points` FROM `v3_turf` WHERE `gang` = ?', [$b]);
    foreach (['lean', 'war', 'hold'] as $s) {
        uw_plan($a) === null || at($a, $s, ['spoils' => 3, 'target' => $b]);
        think($a);
    }
    $free = uw_plan_start($c, 'revenge', ['target' => $b], time());
    check($free !== null && covers($b) === 3 && $db->value('SELECT `points` FROM `v3_turf` WHERE `gang` = ?', [$b]) === $turf && uw_gang($b)['kitty'] >= $kitty && $db->value('SELECT 1 FROM `gangwars`') === null, "{$what}: nothing is taken from them", [$free, covers($b), uw_gang($b)['kitty']]);
    // and their own plan goes nowhere that costs them something
    uw_plan_start($b, 'name', [], time()) === null && at($b, 'gift');
    think($b);
    $db->exec("UPDATE `v4_uw_plans` SET `aim` = 'trade', `trade` = 'press', `st` = JSON_SET(`st`, '$.goal', 3) WHERE `slot` = ?", [$b]);
    at($b, 'money');
    think($b);
    $say = [uw_gang($b)['kitty'], uw_gang($b)['arms']];
    check($say === [$kitty, 0], '    and they spend nothing on plans of their own', $say);
    for ($i = 0; $i < 6 && uw_plan($b) !== null; $i++) {
        think($b, true);
    }
    check(uw_plan($b) === null && last_plan($b)['how'] === 'left', '    which are put away', last_plan($b));
    $db->run(...$out);
}
clean();
$GLOBALS['mcc_uw_dice'] = 1;
$db->exec("INSERT INTO `v4_firm_staff` (`firm`, `userid`) VALUES (?, 3)", [$firm[1]]);
$db->exec('UPDATE `v4_firms` SET `npc` = 0 WHERE `id` = ?', [$firm[3]]);
uw_plan_start($a, 'trade', ['trade' => 'laundry', 'target' => $b], time());
$db->exec("UPDATE `v4_uw_plans` SET `st` = JSON_SET(`st`, '$.goal', 4) WHERE `slot` = ?", [$a]);
at($a, 'call', ['goal' => 4]);
for ($i = 0; $i < 12; $i++) {
    think($a);
    uw_plan($a) === null || at($a, 'call', ['goal' => 4]);
}
check($db->value('SELECT COUNT(*) FROM `v4_big_covers` WHERE `firm` IN (?, ?)', [$firm[1], $firm[3]]) == 0 && covers($a) >= 1, 'nor from a company with a player at a post, or a player\'s own', covers($a));
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 3');
$db->exec('UPDATE `v4_firms` SET `npc` = 1');
clean();
turf_add(1, $theirs, 500);
check(uw_plan_start($a, 'city', ['city' => 1], time()) !== null, 'and a city that players have is not wanted');
$ago = turf_week(time() - 7 * 86400);
$db->exec('UPDATE `v3_turf` SET `week` = ?, `points` = 40000000 WHERE `gang` = ?', [$ago, $theirs]);
[$least, $x] = [(int)round(40000000 * turf_week_left() / (7 * 86400)), uw_aim_towns(1)[1]['players']];
check($x > 0 && abs($x - $least) < 9000, 'what they did last week counts for them as it does for residents, or every Monday it would be nobody\'s', [$x, $least]);
clean();
turf_add(1, 987654, 500);
check(uw_aim_towns(1)[1]['players'] === 0 && ($no = uw_plan_start($a, 'city', ['city' => 1], time())) === null, 'one that a gang had which is no more is not theirs', $no ?? '');

echo "# a robbery they planned, and a player who has come in since\n";
$night = function (int $job) use ($db): string {
    $db->transaction(fn () => big_job_end($job, [100, 1]));
    return (string)$db->value('SELECT `state` FROM `v4_big_jobs` WHERE `id` = ?', [$job]);
};
$vault = function () use ($db, $a, $b): int {
    clean();
    $db->exec('UPDATE `gangs` SET `gangMONEY` = 60000 WHERE `gangID` = ?', [$b]);
    $db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `gang` = ?', [$a]);
    uw_plan_start($a, 'revenge', ['target' => $b], time());
    at($a, 'lean', [], 1);
    think($a);
    return (int)(uw_plan($a)['st']['job'] ?? 0);
};
$had = fn (): int => (int)$db->value('SELECT `gangMONEY` FROM `gangs` WHERE `gangID` = ?', [$b]);
$j = $vault();
check($j > 0 && $night($j) === 'won', 'with nobody in the way it goes ahead', $j);
$ends = [
    'while they still want it' => fn () => null,
    'after they have given it up' => fn () => uw_plan_end($a, 'left', 'x', time()),
    'after they have found something else to want' => fn () => uw_aim_turn_to(uw_plan($a), uw_gang($a), 'name', [], 'turn_name', time()),
];
foreach ($ends as $what => $f) {
    $j = $vault();
    $f();
    $db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = 3', [$b]);
    $s = $night($j);
    check($j > 0 && $s === 'off' && $had() === 60000, "a vault a player has a share in is left shut, {$what}", [$j, $s, $had()]);
}
clean();
$till = function () use ($db, $a): array {
    clean();
    $db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `gang` = ?', [$a]);
    uw_plan_start($a, 'name', [], time());
    at($a, 'job');
    think($a);
    $j = (int)(uw_plan($a)['st']['job'] ?? 0);
    return [$j, (int)$db->value('SELECT `target` FROM `v4_big_jobs` WHERE `id` = ?', [$j])];
};
[$j] = $till();
check($j > 0 && $night($j) === 'won', 'nor is there anything the matter with a till', $j);
[$j, $f] = $till();
$db->run('INSERT INTO `v4_firm_staff` (`firm`, `userid`) VALUES (?, 3)', [$f]);
check($j > 0 && $night($j) === 'off' && (int)$db->value('SELECT `till` FROM `v4_firms` WHERE `id` = ?', [$f]) === 900000, 'unless a player has taken a post there', $j);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 3');
clean();
$db->exec("UPDATE `v4_resident_gangs` SET `foe` = ?, `foe_why` = 'words' WHERE `gang` = ?", [$b, $a]);
uw_gangs(true);
check(uw_plan_start($a, 'revenge', [], time()) === null && !str_contains(uw_plan($a)['why'], 'lost to') && !str_contains(uw_plan($a)['why'], 'beat them'), 'bad blood is not a war that was lost', uw_plan($a)['why'] ?? '');

echo "# what is refused\n";
clean();
foreach (['aim' => [$a, 'moon', []], 'gang' => [$small, 'name', []], 'self' => [$a, 'revenge', ['target' => $a]], 'reason' => [$a, 'revenge', []], 'place' => [$a, 'city', ['city' => 9999]], 'trade' => [$a, 'trade', ['trade' => 'circus']]] as $k => [$g, $aim, $where]) {
    $no = uw_plan_start($g, $aim, $where, time());
    check(is_string($no) && str_ends_with($no, '.') && uw_plan($g) === null, "no: {$k}", $no);
}
check(uw_plan_start($a, 'name', [], time(), 'Because somebody asked.') === null && uw_plan($a)['why'] === 'Because somebody asked.' && uw_plan_start($a, 'chair', [], time()) !== null, 'one thing at a time');
check(!uw_plan_push($b, 5, 'x') && uw_plan_push($a, 80, 'It is going well.') && uw_plan($a)['score'] === 100 && uw_plan_push($a, -70, '') && uw_plan($a)['score'] === 30, 'likelier or less so, and never more than certain');
check(count(uw_plans()) === 1 && uw_plans()[$a]['st']['hist'][1][1] === 'It is going well.', 'all of them at once, with what has been said');
uw_plan_push($a, -25, '');
think($a);
check(last_plan($a)['how'] === 'lost' && $heard === [['plan_lost', $a, 0]], 'they lose heart', $heard);

echo "# a site that was down\n";
clean();
uw_plan_start($a, 'name', [], time());
$p = uw_plan($a);
$p['st'] = ['seen' => time() - 40 * 86400, 'from' => time() - 39 * 86400] + $p['st'];
uw_plan_keep($p);
$db->exec('UPDATE `v4_uw_plans` SET `began` = ?, `due` = ? WHERE `id` = ?', [time() - 41 * 86400, time() - 39 * 86400, $p['id']]);
uw_aim_turn(uw_gang($a), time());
$one = uw_plan($a) !== null;
uw_aim_turn(uw_gang($a), time() + 7200);
check($one && uw_plan($a) !== null, 'forty days that nobody lived through do not count, at the first look or at the second', last_plan($a));

echo "# what happens to them\n";
clean();
uw_plan_start($a, 'name', [], time());
uw_happened('raid', ['gang' => $a, 'case' => 1]);
uw_happened('convicted', ['gang' => $a, 'case' => 1]);
uw_happened('split', ['gang' => $a, 'other' => $b]);
$p = uw_plan($a);
check($p['score'] === 15 && count($p['st']['hist']) === 4, 'raids, judges and empty chairs make it less likely', $p);
uw_happened('war_won', ['gang' => $a, 'other' => $b]);
check(uw_plan($a)['score'] === 21 && uw_plan($a)['st']['war_won'] === 1, 'a war that is won is as good as a big job');
uw_happened('gone', ['gang' => $a]);
check(uw_plan($a) === null && last_plan($a)['how'] === 'gone', 'and nobody who has gone wants anything');
uw_happened('betrayed', ['gang' => $b, 'other' => $a, 'why' => 'x']);
check(uw_plan_start($a, 'revenge', [], time()) === null && uw_plan($a)['target'] === $b, 'a promise that was broken is something to be sorry for');
for ($i = 0; $i < 40 && uw_plan($a) !== null; $i++) {
    uw_happened('coup', ['gang' => $a, 'who' => $i]);
}
check(uw_plan($a) === null, 'a new president may want nothing of the kind');
uw_happened('war_lost', ['gang' => $a, 'other' => $theirs]);
$db->exec("UPDATE `v4_uw_gangs` SET `st` = '{}' WHERE `gang` = ?", [$a]);
uw_happened('war_lost', ['gang' => $a, 'other' => $theirs]);
check(!isset(uw_gang($a)['st']['aim']) && uw_plan_start($a, 'revenge', [], time()) !== null, 'against players nobody holds a grudge here');
clean();
check(uw_aim_turn(uw_gang($a), time()) === false && uw_plan($a) === null && isset(uw_gang($a)['st']['aim']['rest']), 'whoever is new to it does not begin at once');
for ($i = 0; $i < 30 && uw_plan($a) === null; $i++) {
    uw_aim_mark($a, ['rest' => 0]);
    think($a);
}
check(uw_plan($a) !== null, 'and then makes up its mind by itself', uw_plan($a));
$db->exec('DELETE FROM `v4_uw_plans`');
$h = uw_gang($a);
$h['st'] = ['aim' => ['last' => 'city']];
$o = uw_aim_wishes($h);
check($o['city'] < $o['trade'] && !isset($o['revenge']), 'not the same thing twice running, and no revenge without a wrong', $o);

echo "# what the city was told\n";
$all = open_lines();
check(count($all) > 5 && !preg_grep('/\{|\bstaff\b|\bowner\b|player/i', $all), 'nothing with a hole in it, and nobody who has no business there', $all);
check(!(int)$db->value("SELECT COUNT(*) FROM `v4_uw_log` WHERE `kind` = 'plan' AND `open` > 0"), 'and never a plan');
echo $failed ? "\n{$failed} failed\n" : "\nall good\n";
exit($failed ? 1 : 0);
