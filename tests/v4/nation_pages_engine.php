<?php
/**
 * LMCodes: what tests/v4/nation_pages.py needs of the cities.  php tests/v4/nation_pages_engine.php town      relations, reasons, a record and a player who is Don
 *   part > engine/mods/NationZzTest.php    a file that stands in for all five parts, with every kind of card, lever and word there is, so that the pages are tried whatever the parts are doing this week
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
if (($argv[1] ?? '') === 'part') {
    echo <<<'PART'
<?php
declare(strict_types=1);
// written by tests/v4/nation_pages.py, and taken away again by it
$GLOBALS['mcc_nation_parts'] = array_intersect_key($GLOBALS['mcc_nation_parts'], ['count' => 1]);
$GLOBALS['mcc_nation_levers'] = $GLOBALS['mcc_nation_says'] = [];
foreach (['ties', 'war', 'laws', 'unrest', 'rising'] as $p) {
    $ask = function (int $n): void { for ($i = 0; $i < $n; $i++) { $GLOBALS['db']->value('SELECT 1'); } };
    nation_part($p, ['step' => fn (int $n): int => $n + 3600,
        'cards' => function (bool $staff) use ($p, $ask): array {
            $ask(4);
            $all = [['id' => 7, 'at' => $p, 'title' => "The <b>{$p}</b> & its friends", 'tag' => 'Second <i>day</i>', 'tone' => 'bad', 'line' => "It began over a \"hat\" & a <u>coat</u>" . ($staff ? ', and he knows whose' : '') . '.', 'cities' => [3, 9, 999], 'when' => time() + 7000,
                'facts' => [['What it <s>cost</s>', 184000], ['Refugees', '44 <s>of them</s>']], 'why' => [['It <s>rained</s>', -6], ['They were paid', 9]], 'bar' => ['left' => 'Vesper <s>', 'right' => 'Slagworth', 'at' => 137], 'list' => [['Odo <s>', 'a general'], ['Bess', '']],
                'levers' => [["{$p}_push", ['id' => 7, 'a' => 3], 'Push the line'], ["{$p}_stuck", ['id' => 7], 'Make them stop'], ['no_such_lever', [], 'Nothing']],
                'says' => [["{$p}_word", ['id' => 7], 'Say a word for peace'], ["{$p}_vote", ['a' => 1, 'id' => 7, 'arg' => 'yes'], 'Vote for it'], ["{$p}_vote", ['id' => 9, 'arg' => 'no'], 'Any Don may say this'], ["{$p}_vote", ['a' => 2, 'id' => 7, 'arg' => 'yes'], 'Vote for another city'], ['no_such_word', [], 'Nothing']]]];
            for ($i = 0; $i < 15; $i++) {
                $all[] = ['id' => 20 + $i, 'at' => $p, 'title' => "Number {$i}", 'levers' => [["{$p}_push", ['id' => 20 + $i, 'a' => 3], 'Push']]];
            }
            return $all;
        },
        'past' => function (bool $staff) use ($p, $ask): array { $ask(2); return array_fill(0, 12, ['id' => 3, 'at' => $p, 'title' => "Over: {$p}", 'line' => $staff ? 'He settled it.' : 'It is over.', 'when' => time() - 400000]); },
        'trade' => function (int $c) use ($ask): array { $ask(1); return [['An <s>embargo', -9]]; }]);
    $did = fn (string $what): callable => function (array $a, int $who, int $now) use ($what): string { $GLOBALS['db']->exec("INSERT INTO `v4_nation_log` (`at`, `kind`, `a`, `b`, `line`) VALUES (?, 'test', ?, ?, ?)", [$now, $a['a'], $a['b'], "{$what}:{$a['id']}:{$a['arg']}"]); return "<b>{$what}</b> it is."; };
    $bar = function (array $a, bool $lock) use ($ask): ?string { $ask(3); return $a['a'] === 2 ? 'Saltgate has no <s>army.' : null; };
    nation_lever("{$p}_start", ['at' => $p, 'name' => "Begin {$p}", 'line' => 'It costs them later.', 'takes' => ['a' => 'city', 'b' => 'city'], 'heavy' => true, 'bar' => $bar, 'plan' => fn (array $a): array => ['About 300 go <s>.', 'It is over by Friday.'], 'do' => $did('start')]);
    nation_lever("{$p}_gift", ['at' => $p, 'name' => 'Pass a rumour', 'line' => 'Somebody hears.', 'takes' => ['a' => 'city', 'arg' => ['good' => 'A kind one', 'bad' => 'A true one']], 'bar' => $bar, 'do' => $did('gift')]);
    nation_lever("{$p}_push", ['at' => $p, 'name' => 'Push', 'takes' => ['id' => 'hidden', 'a' => 'city'], 'bar' => $bar, 'do' => $did('push')]);
    nation_lever("{$p}_stuck", ['at' => $p, 'name' => 'Stop', 'takes' => ['id' => 'hidden'], 'bar' => fn (array $a, bool $l): ?string => 'They stopped a minute ago.', 'do' => $did('stuck')]);
    nation_say("{$p}_word", ['at' => $p, 'name' => 'A word', 'takes' => ['id' => 'hidden'], 'bar' => function (array $a, int $u) use ($ask): ?string { $ask(1); return null; }, 'do' => $did('word')]);
    nation_say("{$p}_vote", ['at' => $p, 'name' => 'Vote', 'who' => 'don', 'takes' => ['id' => 'hidden', 'a' => 'city', 'arg' => ['yes' => 'For', 'no' => 'Against']], 'do' => $did('vote')]);
    nation_say("{$p}_offer", ['at' => $p, 'name' => "Offer {$p}", 'line' => 'You write.', 'who' => 'don', 'takes' => ['a' => 'city', 'b' => 'city'], 'do' => $did('offer')]);
    nation_say("{$p}_cheer", ['at' => $p, 'name' => "Cheer {$p}", 'line' => 'You clap.', 'takes' => ['a' => 'city'], 'do' => $did('cheer')]);
}

PART;
    exit(0);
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
if (($argv[1] ?? '') === 'now') {
    nation_ties();
    nation_fresh();
    city_names();
    $n = $db->num_queries;
    $door = $GLOBALS['mcc_god_doors']['nations'];
    echo json_encode([$door['now'](), $db->num_queries - $n, isset(MCC_ICONS[$door['icon']]), is_file($door['page'])]);
    exit(0);
}
$now = time();
nation_hour($now);
$db->exec('DELETE FROM `v4_nation_marks`');
$db->exec("UPDATE `v4_nation_ties` SET `base` = 0, `live` = '[]', `score` = 0, `mood` = 'even'");
nation_mark(3, 9, 'insult', -60, 'Forty crates of candles were <b>soap</b>', 9);
nation_mark(3, 9, 'insult', -55, 'The border was shut, and forgotten', 9);
nation_mark(1, 3, 'thanks', 35, 'They stood together over the coal', 9);
nation_mark(4, 5, 'thanks', 60, 'A wedding', 9);
nation_mark(4, 5, 'thanks', 20, 'Another wedding', 9);
nation_mark(6, 7, 'insult', -35, 'A guard was rude about a hat', 9);
$db->exec('UPDATE `v4_nation_ties` SET `was` = 0');
nation_anger(6, 720);
nation_out_set(10, $now + 400000, $now);
nation_log('test', 'Vesper & Slagworth <b>are</b> talking.', 3, 9);
$db->exec("REPLACE INTO `v4_hall_terms` (`city`, `week`, `userid`, `promise`, `policy`, `tax`, `votes`, `turnout`) VALUES (1, ?, 2, 'steady', 'steady', 5, 3, 5)", [turf_week()]);
echo json_encode(array_count_values(array_column(nation_ties(), 'mood')));
