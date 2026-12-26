<?php
/**
 * LMCodes: The Hand is kind (engine/mods/GodGifts.php): a run of luck, money and a talent, each from the asking to its end, to the dollar, with everybody gone who can be, and no player the poorer or the wiser.
 * Against a fresh game:  php tests/v4/god_gifts_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$start = time();
$world = fn (): int => $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1') + $one('SELECT COALESCE(SUM(`saved`), 0) FROM `v4_resident_means`');
$vault = fn (): int => $one('SELECT `vault` FROM `v4_harrow` WHERE `id` = 1');
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$beats = fn (int $act): array => array_column($db->all('SELECT `line` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]), 'line');
$kinds = fn (int $act): array => array_column($db->all('SELECT `kind` FROM `v4_god_beats` WHERE `act` = ? ORDER BY `id`', [$act]), 'kind');
$news = fn (int $id): array => array_column($db->all("SELECT `text` FROM `v4_resident_news` WHERE `a` = ? AND `kind` = 'luck' AND `at` >= ? ORDER BY `id`", [$id, $start]), 'text');
/** So much put by, reckoned up to this moment, so that nothing is lived on in between. $next: MCC_HANDS_NEVER for one on a wage. */
$purse = function (int $id, int $saved, int $next = MCC_HANDS_NEVER) use ($db): void {
    $db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`, `worth`, `at`, `next`) VALUES (?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE `saved` = VALUES(`saved`), `worth` = VALUES(`worth`), `at` = VALUES(`at`), `next` = VALUES(`next`)', [$id, $saved, $saved, time() + 86400, $next]);
};
$as = fn (int $id, string $set, array $with = []): int => $db->exec("UPDATE `v4_residents` SET {$set} WHERE `userid` = ?", [...$with, $id]);
// nobody has anything to do with anybody but who is told to
$db->exec("UPDATE `v4_residents` SET `rival` = 0, `temper` = 'cold', `trade` = 'nurse', `starts` = 0");
$db->exec('UPDATE `v4_lives` SET `sweet` = 0, `spouse` = 0, `warmth` = 0, `heir` = 0, `house` = 0');
foreach ($ids as $id) {
    life_of($id);
    $purse($id, 1000000);
}
$powers = god_powers();
/** What living costs is reckoned by the second: it stands still here, so that every dollar can be counted. */
$still = fn (): int => $db->exec('UPDATE `v4_resident_means` SET `at` = ?', [time() + 86400]);
$boot = $turn;
$turn = function (int $now) use ($boot, $still): void {
    $still();
    $boot($now, 1);
};
$days = function (int $act, int $from) use ($turn): void {
    for ($t = $from; $t < $from + 15 * 86400 && god_get($act)['ended'] === 0; $t += 3600) {
        $turn($t);
    }
};

echo "# the three of them\n";
check(!array_diff(['bless', 'rich', 'talent'], array_keys($powers)) && array_unique(array_map(fn (string $k): string => $powers[$k]['group'], ['bless', 'rich', 'talent'])) === ['gift'], 'three powers, all of them gifts');
$words = god_words('gifts');
check(!array_filter($words, fn (array $l): bool => count(array_unique($l)) < 4) && !preg_grep('/[^\x20-\x7e]/', array_merge(...array_values($words))), 'four ways at least of saying each thing, in plain letters', array_keys(array_filter($words, fn (array $l): bool => count($l) < 4)));
$public = array_merge(...array_values(array_filter($words, fn (string $k): bool => str_starts_with($k, 'news_'), ARRAY_FILTER_USE_KEY)));
check(!preg_grep('/^has /', $public, PREG_GREP_INVERT) && !preg_grep('/\b(staff|administrator|admin|the hand|god|chosen|player|harrow|vault)\b/i', $public), 'what the city hears follows a name, and gives nothing away');
check(!array_filter($public, fn (string $l): bool => str_starts_with(life_past($l), 'has ') || life_past($l) === ''), 'and can be told as a line of a life');
preg_match_all('/gifts_(?:beat|news|end)\(\$a, \$x, (?:\$now, )?\'([a-z_]+)\'/', (string)file_get_contents('engine/mods/GodGifts.php'), $used);
$made = array_merge(...array_map(fn (string $t): array => ["{$t}_first", "{$t}_so_far", "{$t}_end", "news_{$t}"], array_keys(MCC_GIFTS_TALENTS)), ...array_map(fn (string $k): array => ["saw_{$k}"], ['level', 'ambition', 'firm', 'firm_gone', 'chair', 'gang', 'gang_gone', 'wed', 'parted', 'maxwill', 'rival', 'ill', 'cell']), ...array_map(fn (string $k): array => ["rich_{$k}"], ['kind', 'hot', 'sly', 'end_firm', 'end_kept', 'end_some', 'end_none']));
check(count($used[1]) > 25 && array_diff([...$used[1], ...$made], array_keys($words)) === [], 'every line that is asked for is there', array_diff([...$used[1], ...$made], array_keys($words)));
foreach (['bless', 'rich', 'talent'] as $k) {
    $arg = $k === 'talent' ? 'learner' : '';
    check(!god_do($k, 2, 1, 0, $arg, 50000)['ok'] && !god_do($k, 999999, 1, 0, $arg, 50000)['ok'], "{$k}: not a player, and not nobody");
    $db->exec("UPDATE `settings` SET `conf_value` = '1' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '1';
    check(!god_do($k, $ids[200], 1, 0, $arg, 50000)['ok'], "{$k}: nor while they are paused");
    $db->exec("UPDATE `settings` SET `conf_value` = '0' WHERE `conf_name` = 'resident_paused'");
    $set['resident_paused'] = '0';
}
$same('after all the refusals');

echo "\n# a run of luck\n";
[$a, $b, $c] = [$ids[200], $ids[201], $ids[202]];
$as($a, "`rival` = ?, `ambition` = 'iron', `goal` = 100, `got` = 40", [$b]);
$as($b, '`rival` = ?', [$a]);
$db->insert('v4_resident_ties', ['a' => $a, 'b' => $b, 'kind' => 'feud', 'won_a' => 4, 'won_b' => 4, 'run' => 1, 'at' => time()]);
$db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `warmth` = 0 WHERE `userid` IN (?, ?)', [$a, $c, $a, $a, $c]);
$db->exec("UPDATE `users` SET `hospital` = 300, `hospreason` = 'Fell off a chair', `exp` = 0 WHERE `userid` = ?", [$a]);
$purse($a, 0);
$was = $world();
$plan = god_plan('bless', god_args($a));
check($plan['why'] === null && str_contains($plan['lines'][1], 'hospital') && count($plan['lines']) === 6, 'the plan has what they need, most needed first', $plan);
check($world() === $was, 'and a plan moves nothing');
$r = god_do('bless', $a, 1);
check($r['ok'] && !god_do('bless', $a, 1)['ok'], 'it is done, and not twice', $r);
$act = god_get($r['id']);
$t = $act['next'];
$turn($t);
check((int)$user($a)['hospital'] === 0 && str_contains($news($a)[0] ?? '', ' '), 'the first thing is out of bed, and the city hears of it', $news($a));
$days($r['id'], $t);
$act = god_get($r['id']);
check($act['how'] === 'over' && $act['slot'] === null && $act['ended'] >= $act['began'] + 5 * 86400 && $act['ended'] < $act['began'] + 5 * 86400 + 3700, 'five days later it is over by itself', $act);
$had = $act['st']['had'];
check($act['st']['did'] >= 4 && $act['st']['did'] <= MCC_GIFTS_BLESS[1] && count($had) >= 4, 'a handful of different things went right', $had);
check(isset($had['peace']) && (int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$b]) !== $a && $one('SELECT COUNT(*) FROM `v4_resident_ties` WHERE `a` = ? AND `b` = ?', [$a, $b]) === 0, 'the feud is over on both sides');
check(isset($had['warm']) && (int)life_of($a)['warmth'] >= 1 && life_of($a)['warmth'] === life_of($c)['warmth'], 'it is warmer at home, for both of them', $had);
check(isset($had['purse']) && god_saved($a) > 0 && $world() === $was, 'what they have put by came out of the vault, to the dollar', [$had, god_saved($a), $world() - $was]);
check(god_saved($a) <= $had['purse'] * ordinary_day(45) * 0.6, 'and it was a modest sum');
check(count($news($a)) >= 1 && count($news($a)) <= 2, 'the city heard of one or two of them', $news($a));
$lines = $beats($r['id']);
check(count($lines) >= $act['st']['did'] + 1 && $kinds($r['id'])[count($lines) - 1] === 'end' && !preg_grep('/[{}]/', $lines), 'every one of them has its beat, and there is a last word', $lines);
echo '      ' . implode("\n      ", $lines) . "\n      " . implode("\n      ", $news($a)) . "\n";
check(!god_do('bless', $a, 1)['ok'], 'not again for five days');

// each kind by itself, from a story that can do nothing else
$life = function (int $id, string $kind, array $more = []) use ($db): array {
    return $db->transaction(function () use ($id, $kind, $more): array {
        $x = gifts_life($id);
        $act = ['id' => 0, 'who' => $id, 'began' => time(), 'ends' => time() + 86400, 'sum' => 0, 'arg' => '', 'st' => $more + ['n' => 0, 'did' => 0, 'was' => gifts_marks($x), 'seen' => gifts_marks($x)]];
        $did = gifts_luck($act, $x, $kind, time());
        return [$did, $act, $x];
    });
};
$d = $ids[203];
$as($d, "`ambition` = 'job', `goal` = 100, `got` = 99");
check($life($d, 'dream', ['news' => 2])[0] === false && (int)$db->value('SELECT `got` FROM `v4_residents` WHERE `userid` = ?', [$d]) === 99, 'a dream that would be a third story in the paper waits');
[$did, $act] = $life($d, 'dream');
$r1 = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$d]);
check($did && $r1['ambition'] !== 'job' && (int)$r1['got'] === 0 && $act['st']['news'] === 1 && $one("SELECT COUNT(*) FROM `v4_resident_news` WHERE `a` = ? AND `kind` = 'want'", [$d]) === 1, 'one step from it the dream is had, and it is news by itself');
$as($d, "`ambition` = 'job', `goal` = 100, `got` = 10");
$life($d, 'dream');
$r1 = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$d]);
check((int)$r1['goal'] === 75 && (int)$r1['got'] === 11, 'a long way from it, less of it will do, and nothing is counted that was not done but tonight', $r1);
$db->exec('UPDATE `users` SET `exp` = 0 WHERE `userid` = ?', [$d]);
$life($d, 'lesson');
check(abs((float)$user($d)['exp'] - resident_exp_need(45) * 0.12) < 1 && (int)$user($d)['level'] === 45, 'a lesson is an eighth of a level');
$life($d, 'word');
check(sway_of($d) === MCC_GIFTS_WORD, 'a good word is clout');
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000');
$was = $world();
check($life($d, 'purse')[0] === false && $world() === $was, 'with nothing in the vault there is no purse, and nothing has moved');
$db->exec('UPDATE `v4_harrow` SET `vault` = 500000, `day` = ?, `day_spent` = 124000', [harrow_today()]);
check($db->transaction(fn (): bool => gifts_purse($d, 100000)) === false && $world() === $was + 499000, 'nor more than a fifth of it in a day, and a no undoes the whole of it', $world() - $was);
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000000000, `day_spent` = 0');
harrow(true);
check(gifts_lacks(['jail' => 100] + gifts_life($d)) && !array_intersect_key(gifts_lacks(['jail' => 100] + gifts_life($d)), ['cure' => 1, 'warm' => 1, 'dream' => 1, 'lesson' => 1]), 'in a cell there is no evening out, no lesson and no dream');

// one a player employs may be lucky, and one in a cell, and one who leaves
$r = god_do('bless', $ids[48], 1);
check($r['ok'], 'one a player employs may have some luck', $r);
$db->exec("UPDATE `users` SET `jail` = 5000, `jail_reason` = 'x' WHERE `userid` = ?", [$ids[204]]);
$r2 = god_do('bless', $ids[204], 1);
$r3 = god_do('bless', $ids[205], 1);
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$ids[205]]);
$days($r['id'], time());
$days($r2['id'], time());
check(god_get($r['id'])['how'] === 'over' && god_get($r2['id'])['how'] === 'over' && god_get($r3['id'])['how'] === 'gone', 'all of them end, one of them because there is nobody left', [god_get($r['id'])['how'], god_get($r2['id'])['how'], god_get($r3['id'])['how']]);
check($one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ?', [$ids[48]]) === 1, 'and the player still has theirs');
$r = god_do('bless', $ids[206], 1);
$turn(time() + 5 * 3600);
check(god_stop($r['id']) === null && $kinds($r['id'])[count($kinds($r['id'])) - 1] === 'end' && god_get($r['id'])['how'] === 'stop', 'it can be let go of');
$same('after a week of luck');

echo "\n# money\n";
$rich = function (string $temper, string $trade, int $i, int $sum = 2000000, int $level = 45) use ($db, $ids, $as, $purse, $world, $vault, $still): array {
    $id = $ids[$i];
    $as($id, '`temper` = ?, `trade` = ?', [$temper, $trade]);
    $db->exec('UPDATE `users` SET `level` = ? WHERE `userid` = ?', [$level, $id]);
    $purse($id, 40000);
    $still();
    $was = [$world(), $vault()];
    $r = god_do('rich', $id, 1, 0, '', $sum);
    return [$r, $was, $id];
};
check(!god_do('rich', $ids[210], 1, 0, '', 0)['ok'] && !god_do('rich', $ids[210], 1, 0, '', 9999)['ok'] && !god_do('rich', $ids[210], 1, 0, '', 200000001)['ok'], 'not nothing, not next to nothing, and not more than may leave the vault today');
check(!god_do('rich', $ids[48], 1, 0, '', 50000)['ok'], 'not one a player employs');
$db->insert('v4_firm_staff', ['firm' => $F2, 'userid' => 3, 'post' => array_key_first(MCC_FIRMS['laundry']['posts']), 'wage' => 500, 'since' => time() - 90000]);
check(!god_do('rich', $ids[41], 1, 0, '', 50000)['ok'], 'nor one whom a player works for');
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 3');
$db->exec('UPDATE `v4_harrow` SET `vault` = 40000');
check(!god_do('rich', $ids[210], 1, 0, '', 10000)['ok'] && $vault() === 40000, 'nor out of an empty vault');
$db->exec('UPDATE `v4_harrow` SET `vault` = 1000000000, `day_spent` = 0');
$plan = god_plan('rich', god_args($ids[210], 0, '', 2000000));
check($plan['why'] === null && str_contains($plan['lines'][0], '$2,000,000 out of the vault, which has $1,000,000,000'), 'the second look says what it is', $plan);

foreach (['kind' => [210, 'nurse'], 'hot' => [211, 'cards'], 'proud' => [212, 'broker'], 'nervy' => [213, 'boxer'], 'cold' => [214, 'books'], 'sly' => [215, 'docks']] as $temper => [$i, $trade]) {
    $db->exec('UPDATE `v4_residents` SET `rival` = 0');                       // whoever else has fallen out by now, with the luck of the day
    [$r, $was, $id] = $rich($temper, $trade, $i);
    check($r['ok'] && $world() === $was[0] && $vault() === $was[1] - 2000000 && god_saved($id) === 2040000 && (int)$user($id)['money'] === 40000, "{$temper}: two million out of the vault and into what they have put by, and none of it in their pocket", $r);
    $t = time();
    $ok = true;
    $low = PHP_INT_MAX;
    for ($n = 0; $n < 220 && god_get($r['id'])['ended'] === 0; $n++) {
        $turn($t += 3600);
        $ok = $ok && $world() === $was[0];
        $low = min($low, god_saved($id));
    }
    $act = god_get($r['id']);
    check($act['how'] === 'over' && $ok && $low >= 40000, "{$temper}: a week later it is over, not a dollar was made or lost on the way, and what was theirs before is theirs still", [$act, $world() - $was[0], $low]);
    $lines = $beats($r['id']);
    check(count($lines) >= 4 && !preg_grep('/[{}]/', $lines), "{$temper}: there is a story to tell", $lines);
    echo '      ' . implode("\n      ", $lines) . "\n" . implode('', array_map(fn (string $l): string => "      * {$l}\n", $news($id)));
    $is = god_saved($id);
    match ($temper) {
        'kind' => check($is <= 2040000 - 240000 && count($news($id)) === 1, 'somebody near them has an eighth of it', $is),
        'hot' => check($is <= 2040000 - 300000 + 100000 && (int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$id]) > 0, 'a hot one has lost some, and has somebody to blame', $is),
        'proud' => check($vault() - $was[1] === -2000000 + 60000 + 40000 && sway_of($id) >= MCC_GIFTS_ROUND + MCC_GIFTS_SEAT, 'a proud one has paid it back into the vault by the glass, and is somebody now', [$vault() - $was[1], sway_of($id)]),
        'nervy' => check($vault() - $was[1] >= -2000000 + 159000, 'a nervous one has sent some back', $vault() - $was[1]),
        'cold' => check($is === 2040000 - 40000, 'a patient one has it all, but for a chair on a committee', $is),
        'sly' => check($act['st']['do'] === [] && (bool)preg_grep('/\$2[01]\d,\d\d\d|\$220,000/', $lines), 'a sly one has lent some, and had it back with something on top', $lines),
    };
    check((int)$db->value('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) === MCC_HANDS_NEVER, "{$temper}: and one who lived on a wage has no more thought of a company");
}
// their family, and a debtor who has gone
[$p, $q] = [$ids[216], $ids[217]];
$db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `warmth` = 2 WHERE `userid` IN (?, ?)', [$p, $q, $p, $p, $q]);
[$r] = $rich('sly', 'docks', 216);
$db->exec('UPDATE `v4_god_acts` SET `st` = JSON_SET(`st`, \'$.loan\', JSON_ARRAY(?, 5000)), `next` = 1 WHERE `id` = ?', [$ids[205], $r['id']]);
$t = time();
for ($n = 0; $n < 5; $n++) {
    $turn($t += 86400);
}
check((int)life_of($p)['warmth'] === 1 && (int)life_of($q)['warmth'] === 1, 'a sly one says no at home, and it is colder there for it', life_of($p));
$db->exec('UPDATE `v4_god_acts` SET `st` = JSON_SET(`st`, \'$.loan\', JSON_ARRAY(?, 5000)) WHERE `id` = ?', [$ids[205], $r['id']]);
$was = $world();
check(god_stop($r['id']) === null && $world() === $was && preg_grep('/5,000/', $beats($r['id'])), 'a debtor who has left the city pays nothing back, also when the story is cut short', $beats($r['id']));
// a debtor who has less, and one a player counts on
$x = ['st' => ['loan' => [$ids[218], 50000], 'away' => 0, 'n' => 1, 'seen' => []], 'id' => 0];
$db->exec('UPDATE `v4_residents` SET `rival` = 0');                       // whoever else has fallen out by now, with the luck of the day
$purse($ids[218], 30000);
$purse($ids[219], 1000000);                                             // a neighbour of somebody rich may have had a present by now
$db->transaction(function () use (&$x, $ids): void { gifts_loan($x, gifts_life($ids[219]), time()); });
check(god_saved($ids[218]) === 0 && god_saved($ids[219]) === 1030000 && (int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[219]]) === $ids[218], 'one who cannot pay all of it pays what there is, and has made an enemy');
$x['st']['loan'] = [$ids[48], 50000];
$had = god_saved($ids[48]);
$db->transaction(function () use (&$x, $ids): void { gifts_loan($x, gifts_life($ids[219]), time()); });
check(god_saved($ids[48]) === $had, 'nothing is collected from one a player counts on');
// a company
[$r, , $id] = $rich('cold', 'nurse', 220, 6000000);
$turn(time() + 6 * 3600);
$next = $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
check($next !== MCC_HANDS_NEVER && $next <= time() + 10 * 3600, 'they are looking round for a company before the day is out', $next - time());
for ($n = 0; $n < 25 && $one('SELECT COUNT(*) FROM `v4_firms` WHERE `owner` = ?', [$id]) === 0; $n++) {
    resident_firm_think($id);
}
check($one('SELECT COUNT(*) FROM `v4_firms` WHERE `owner` = ? AND `npc` = 1', [$id]) === 1, 'and by the residents\' own rules they open one', $n);
$days($r['id'], time() + 7 * 3600);
$lines = $beats($r['id']);
$name = resident_plain(text_from_html((string)$db->value('SELECT `name` FROM `v4_firms` WHERE `owner` = ?', [$id])));
check((bool)array_filter($lines, fn (string $l): bool => str_contains($l, $name)) && str_contains(end($lines), 'a company of their own') && $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) !== MCC_HANDS_NEVER, 'the story has it, and an owner goes on thinking like one', $lines);
// a player takes them on while they are looking
[$r, , $id] = $rich('cold', 'nurse', 223, 6000000);
$turn(time() + 6 * 3600);
$looking = $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$id]);                        // they may have found a post of their own by now
$db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $id, 'post' => array_key_last(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time() - 90000]);
$turn(time() + 36 * 3600);
check($looking !== MCC_HANDS_NEVER && $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) === MCC_HANDS_NEVER, 'one whom a player takes on meanwhile stops looking, and stays where they are');
$days($r['id'], time() + 37 * 3600);
check($one('SELECT COUNT(*) FROM `v4_firm_staff` WHERE `userid` = ? AND `firm` = ?', [$id, $mine['id']]) === 1, 'to the end');
[$r, , $id] = $rich('kind', 'nurse', 221, 20000, 2);
$days($r['id'], time());
check($one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$id]) === MCC_HANDS_NEVER && god_get($r['id'])['how'] === 'over', 'a beginner opens nothing');
[$r, , $id] = $rich('hot', 'cards', 222);
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$id]);
$turn(time() + 86400);
check(god_get($r['id'])['how'] === 'gone', 'one who leaves takes the story along');
$db->exec("UPDATE `v4_residents` SET `rival` = 0 WHERE `rival` > 0");
$same('after a week of money');

echo "\n# a talent\n";
$has = fn (int $id): ?array => $db->row('SELECT * FROM `v4_god_talents` WHERE `userid` = ?', [$id]);
check(array_keys(($powers['talent']['options'])(god_args($ids[230]))) === ['learner', 'tongue', 'fighter', 'trader'], 'there are four');
check(!isset(($powers['talent']['options'])(god_args($ids[100]))['fighter']) && !god_do('talent', $ids[100], 1, 0, 'fighter')['ok'], 'nobody is a fighter below the level where residents have grades');
check(!god_do('talent', $ids[230], 1, 0, 'genius')['ok'], 'and there is no fifth');
/** A turn of theirs, as resident_live() has it. */
$lead = function (int $id) use ($db, $user, $still): string {
    $still();
    return $db->transaction(function () use ($id, $db, $user): string {
        $u = $user($id);
        $r = $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
        return resident_as($u, fn (): string => implode('', array_map(fn (callable $l): string => $l($r, $u, []), $GLOBALS['mcc_resident_leads'])));
    });
};
$yesterday = fn (int $id): int => $db->exec("UPDATE `v4_god_talents` SET `day` = '2020-01-01' WHERE `userid` = ?", [$id]);
$stats = fn (int $id): array => array_map('floatval', $db->row('SELECT `strength`, `agility`, `guard` FROM `userstats` WHERE `userid` = ?', [$id]));
foreach (['learner' => 230, 'tongue' => 231, 'fighter' => 232, 'trader' => 233] as $talent => $i) {
    $id = $ids[$i];
    $full = resident_pocket(45);
    $db->exec('UPDATE `users` SET `money` = ?, `exp` = 0 WHERE `userid` = ?', [$full, $id]);
    $db->exec('UPDATE `userstats` SET `strength` = 1000, `agility` = 200000, `guard` = 1000 WHERE `userid` = ?', [$id]);
    $as($id, '`temper` = ?, `rival` = ?', [$talent === 'trader' ? 'sly' : 'cold', $talent === 'tongue' ? $ids[234] : 0]);
    $purse($id, 100000);
    $plan = god_plan('talent', god_args($id, 0, $talent));
    $r = god_do('talent', $id, 1, 0, $talent);
    check($r['ok'] && count($plan['lines']) === 3 && $has($id)['talent'] === $talent && $has($id)['day'] === null, "{$talent}: given", [$r, $plan]);
    $was = $world() + (int)$user($id)['money'];
    $clout = sway_of($id);
    $took = '';
    for ($n = 0; $n < 12; $n++) {
        $took .= $lead($id);
    }
    check($took === '', "{$talent}: it never takes the turn");
    $u = $user($id);
    match ($talent) {
        'learner' => check(abs((float)$u['exp'] - 4 * resident_exp_turn(45)) < 0.01, 'learner: four turns\' worth in a day and no more, however many turns there are', $u['exp']),
        'tongue' => check(sway_of($id) === $clout + 2, 'tongue: two clout in a day'),
        'fighter' => check(abs($stats($id)['strength'] - 1000 - gifts_muscle(45) * 0.04) < 1 && $stats($id)['agility'] === 200000.0, 'fighter: a day\'s muscle, and what they had above the grade is left', $stats($id)),
        'trader' => check(god_saved($id) === 100000 + 3 * intdiv($full, 6) && $was === $world() + (int)$u['money'] && (int)$u['money'] >= intdiv($full, 2) - 2, 'trader: half a pocket in a day, out of the one place and into the other', [god_saved($id), $u['money']]),
    };
    $turn(time() + 5 * 3600);
    $days($r['id'], time() + 6 * 3600);
    $lines = $beats($r['id']);
    check(god_get($r['id'])['how'] === 'over' && $has($id)['talent'] === $talent && count($lines) >= 4 && !preg_grep('/[{}]/', $lines), "{$talent}: the story ends and the talent stays", $lines);
    echo '      ' . implode("\n      ", $lines) . "\n" . implode('', array_map(fn (string $l): string => "      * {$l}\n", $news($id)));
    check(count($news($id)) <= 2, "{$talent}: the city hears of it twice at most");
    if ($talent === 'tongue') {
        check((int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$id]) !== $ids[234], 'tongue: the one they could not stand is no enemy any more');
        for ($n = 0; $n < 120; $n++) {
            $yesterday($id);
            $lead($id);
            $lead($id);
        }
        check(sway_of($id) === MCC_GIFTS_TONGUE, 'tongue: and it stops where more would make no difference', sway_of($id));
    }
    if ($talent === 'fighter') {
        foreach ([45, 46, 70, 100, 8] as $level) {
            $db->exec('UPDATE `users` SET `level` = ? WHERE `userid` = ?', [$level, $id]);
            $prior = $stats($id);
            for ($n = 0; $n < 40; $n++) {
                $yesterday($id);
                $lead($id);
            }
            $now = $stats($id);
            $ok = array_filter($now, fn (float $v, string $k): bool => $v < $prior[$k] || ($v > $prior[$k] && $v > resident_stat($level) * 1.06 * 1.000001) || $v < floor(resident_stat($level) * 1.06) - 1, ARRAY_FILTER_USE_BOTH);
            check($ok === [], "fighter: at level {$level} up to the hardest grade, not past it, and never down", [$prior, $now, resident_stat($level) * 1.06]);
        }
        check(gifts_muscle(5) <= resident_stat(5) * 0.88, 'fighter: and one a beginner could meet would be as plain as the rest');
    }
}
check((int)$db->value('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$ids[234]]) !== $ids[231], 'nor the other way round');
// a whole turn, as the residents have it
$as($ids[230], '`starts` = ?, `due` = 1', [(int)date('G')]);
$db->exec('UPDATE `users` SET `gang` = 0, `hospital` = 0, `jail` = 0, `exp` = 0 WHERE `userid` = ?', [$ids[230]]);
$db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$ids[230]]);
$yesterday($ids[230]);
resident_turn($ids[230]);
check((int)$has($ids[230])['got'] === 1 && (float)$user($ids[230])['exp'] >= resident_exp_turn(45) * 0.99, 'and in a turn of their own they use it once', [$has($ids[230]), $user($ids[230])['exp']]);      // whoever loses a fight in it loses a point or two
$db->exec('DELETE FROM `v3_travel` WHERE `userid` = ?', [$ids[230]]);                                   // and it may have been a turn at the station
$id = $ids[230];
check(!god_do('talent', $id, 1, 0, 'tongue')['ok'], 'not another so soon');
$db->exec('UPDATE `v4_god_acts` SET `began` = `began` - 15 * 86400 WHERE `who` = ?', [$id]);
check(!god_do('talent', $id, 1, 0, 'learner')['ok'], 'nor the same again');
$plan = god_plan('talent', god_args($id, 0, 'tongue'));
check((bool)preg_grep('/takes the place of what they have now \(a quick learner\)/', $plan['lines']), 'a second one takes the place of the first, and says so', $plan);
$r = god_do('talent', $id, 1, 0, 'tongue');
$exp = (float)$user($id)['exp'];
$lead($id);
check($r['ok'] && $has($id)['talent'] === 'tongue' && (float)$user($id)['exp'] === $exp && $one('SELECT COUNT(*) FROM `v4_god_talents` WHERE `userid` = ?', [$id]) === 1, 'and the first is gone, with what it brought left where it is');
check(god_stop($r['id']) === null && $has($id) !== null, 'a talent stays when its story is cut short');
$r = god_do('talent', $ids[235], 1, 0, 'trader');
$db->transaction(fn () => resident_depart($ids[235]));
check($has($ids[235]) === null, 'it leaves the city with them');
$turn(time() + 86400);
check(god_get($r['id'])['how'] === 'gone', 'and so does its story');
$db->exec('UPDATE `users` SET `level` = 100 WHERE `userid` = ?', [$ids[236]]);
check(!god_do('talent', $ids[236], 1, 0, 'learner')['ok'], 'there is nothing left to learn at the top');
check(god_do('talent', $ids[48], 1, 0, 'learner')['ok'], 'one a player employs can have one');
$days((int)$db->value('SELECT MAX(`id`) FROM `v4_god_acts`'), time());
check(god_picture($id)['talent'] === 'tongue' && gifts_talent_name('tongue') === 'A silver tongue', 'the room can see it');

echo "\n# what it costs\n";
$db->seen = [];
$lead($ids[237]);
$asked = array_filter(array_keys($db->seen), fn (string $q): bool => str_contains($q, 'v4_god_talents'));
$db->seen = null;
check(count($asked) === 1, 'one read at the turn of somebody without a talent', $asked);
$db->exec("UPDATE `v4_god_talents` SET `day` = '2020-01-01'");
$from = hrtime(true);
for ($n = 0; $n < 200; $n++) {
    $db->row('SELECT `talent`, `day`, `got` FROM `v4_god_talents` WHERE `userid` = ?', [$ids[237]]);
}
echo '      ' . round((hrtime(true) - $from) / 2e8, 3) . " ms for each turn\n";
$most = [];
foreach (['bless' => ['', 0], 'rich' => ['', 300000], 'talent' => ['trader', 0]] as $k => [$arg, $sum]) {
    foreach ([250, 251, 252] as $j => $i) {
        $as($ids[$i], '`temper` = ?, `trade` = ?', [['hot', 'kind', 'sly'][$j], ['cards', 'nurse', 'books'][$j]]);
        $r = god_do($k, $ids[$i], 1, 0, $arg, $sum);
        for ($t = time(); $t < time() + 8 * 86400 && god_get($r['id'])['ended'] === 0; $t += 3600) {
            if (!god_due([], $t)) {
                continue;
            }
            $db->seen = [];
            $from = hrtime(true);
            $m = [];
            god_step($m, $t, 0.0);
            $most[$k][] = [count($db->seen), (hrtime(true) - $from) / 1e6];
            $db->seen = null;
        }
    }
    [$q, $ms] = [array_column($most[$k], 0), array_column($most[$k], 1)];
    sort($q);
    sort($ms);
    echo "      {$k}: " . count($q) . ' looks, ' . $q[intdiv(count($q), 2)] . ' different queries in the middle and ' . end($q) . ' at most, ' . round($ms[intdiv(count($ms), 2)], 2) . ' ms in the middle and ' . round(end($ms), 2) . " at most, with everything that is God.php's\n";
    check(end($q) <= 45, "{$k}: a look is a few dozen questions at the very most", end($q));
}

echo "\n# whom a player has taken on\n";
$db->exec('UPDATE `v4_residents` SET `rival` = 0');                       // as they were, whatever the luck of the day has made of them
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$ids[201]]);
$post = fn (int $id) => $db->insert('v4_firm_staff', ['firm' => $mine['id'], 'userid' => $id, 'post' => array_key_first(MCC_FIRMS['garage']['posts']), 'wage' => 500, 'since' => time()]);
$undone(function () use ($db, $ids, $one, $as): void {
    [$x, $e] = [$ids[200], $ids[48]];
    $as($x, "`temper` = 'kind'");
    $db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `house` = 77 WHERE `userid` IN (?, ?)', [$x, $e, $x, $x, $e]);
    $db->exec('UPDATE `v4_residents` SET `home` = 9 WHERE `userid` IN (?, ?)', [$x, $e]);
    $a = ['id' => 0, 'who' => $x, 'sum' => 0, 'st' => []];
    $l = gifts_life($x);
    check(gifts_near($l, ['spouse', 'house', 'city']) === null, 'whoever a player employs is given no part of anybody\'s money: they would open a shop with it, and the player would have an empty stool');
    $db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = ?', [$e]);
    check((gifts_near($l, ['spouse'])['userid'] ?? 0) === $e && (gifts_near($l, ['city'])['userid'] ?? 0) === $e, 'and when they are nobody\'s, they are');
});
$undone(function () use ($db, $ids, $one, $purse, $post): void {
    $x = $ids[201];
    $purse($x, 100000, time() + 3600);
    $did = god_do('rich', $x, 1, 0, '', 50000000);
    $next = fn (): int => $one('SELECT `next` FROM `v4_resident_means` WHERE `userid` = ?', [$x]);
    $post($x);
    $on = [];
    foreach ([2, 24, 46] as $h) {
        god_go_on($did['id'], time() + $h * 3600);
        $on[] = $next() >= time() + ($h + 24) * 3600;
    }
    check($did['ok'] && $on === [true, true, true], 'somebody who was saving for a company, and is taken on by a player in the middle of it, does not look for one before the next step', $on);
    god_go_on($did['id'], time() + 9 * 86400);
    check(god_get($did['id'])['ended'] > 0 && $next() === MCC_HANDS_NEVER, 'and has no more thought of it when the story is over');
});
$undone(function () use ($db, $ids, $one, $as): void {
    $x = $ids[202];
    $as($x, "`temper` = 'hot'");
    $db->exec('UPDATE `v4_residents` SET `home` = 9 WHERE `userid` IN (?, ?)', [$x, $ids[203]]);
    $db->exec('DELETE FROM `v4_resident_hands` WHERE `userid` = ?', [$x]);                               // or it is somebody they work with
    $db->exec('INSERT INTO `v4_king_patrons` (`userid`, `climber`) VALUES (2, ?)', [$ids[203]]);
    $did = god_do('rich', $x, 1, 0, '', 1000000);
    $a = god_get($did['id']);
    gifts_temper($a, gifts_life($x), time());
    check($a['st']['away'] > 0 && $one('SELECT COUNT(*) FROM `v4_residents` WHERE `rival` IN (?, ?)', [$x, $ids[203]]) === 0, 'nobody a player stands behind has an enemy by it');
    $db->exec('DELETE FROM `v4_king_patrons` WHERE `climber` = ?', [$ids[203]]);
    gifts_temper($a, gifts_life($x), time());
    check($one('SELECT `rival` FROM `v4_residents` WHERE `userid` = ?', [$x]) === $ids[203], 'and anybody else has');
});

echo "\n# and nobody was told\n";
$same('at the end of it all');
check($told($start) === [], 'nothing the public can read says how it came about', $told($start));
check((string)file_get_contents($errors) === '', 'no errors', (string)file_get_contents($errors));
unlink($errors);
echo "\n" . ($failed ? "{$failed} failed" : 'all good') . "\n";
exit($failed ? 1 : 0);
