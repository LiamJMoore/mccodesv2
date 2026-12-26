<?php
/**
 * LMCodes: residents' lives and the great houses, below the pages. tests/v4/resident_lives.py runs this against a fresh game:  php tests/v4/resident_lives_engine.php
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
chdir(dirname(__DIR__, 2));
require 'lib/basic_error_handler.php';
const MONO_ON = 1;
foreach (['version', 'helpers', 'Ui', 'Art', 'ItemArt', 'CityMap', 'Play', 'Bonus', 'Wire', 'Economy', 'Items', 'Formula', 'Combat', 'Schema', 'Progress'] as $f) {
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
$failed = 0;
function check(bool $ok, string $what, mixed $detail = ''): void
{
    global $failed;
    echo ($ok ? 'ok    ' : 'FAIL  ') . $what . ($ok || $detail === '' ? '' : "\n      " . substr((string)json_encode($detail, JSON_PARTIAL_OUTPUT_ON_ERROR), 0, 400)) . "\n";
    $failed += $ok ? 0 : 1;
}
$one = fn (string $sql, array $p = []): int => (int)$db->value($sql, $p, 0);
$user = fn (int $id): array => $db->row('SELECT * FROM `users` WHERE `userid` = ?', [$id]);
$here = fn (): int => $one('SELECT COUNT(*) FROM `v4_residents` WHERE `state` = 1');
$anyone = fn (string $more = '1 = 1'): int => $one("SELECT `u`.`userid` FROM `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` WHERE `r`.`state` = 1 AND `u`.`gang` = 0 AND `u`.`hospital` = 0 AND {$more} ORDER BY `u`.`userid` LIMIT 1");


$GLOBALS['mcc_db_throw'] = true;                                         // as in the residents' round: trouble is shown
$db->exec('UPDATE `users` SET `laston` = 0');
$db->exec("UPDATE `settings` SET `conf_value` = '160' WHERE `conf_name` = 'resident_target'");
check(resident_move_in(160) === 160, 'a hundred and sixty move in');
$db->exec("UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` SET `u`.`location` = 1, `r`.`home` = 1, `r`.`rival` = 0, `r`.`temper` = 'kind', `u`.`level` = 40, `u`.`maxhp` = 2050, `u`.`hp` = 2050, `u`.`energy` = `u`.`maxenergy`, `u`.`money` = 5000");
$db->exec('DELETE FROM `v4_resident_news`');
$row = fn (int $id): array => $db->row('SELECT * FROM `v4_residents` WHERE `userid` = ?', [$id]);
$life = fn (int $id): array => $db->row('SELECT * FROM `v4_lives` WHERE `userid` = ?', [$id]) ?? [];
$house = fn (int $id): array => $db->row('SELECT * FROM `v4_great` WHERE `id` = ?', [$id]) ?? [];
$news = fn (string $kind): int => $one('SELECT COUNT(*) FROM `v4_resident_news` WHERE `kind` = ?', [$kind]);
$said = fn (int $id): string => implode(' | ', array_column($db->all('SELECT `text` FROM `v4_life_lines` WHERE `userid` = ? ORDER BY `id`', [$id]), 'text'));
$tie = fn (int $a, int $b): ?array => great_tie($a, $b);
$players = $db->all('SELECT * FROM `users` WHERE `user_level` > 0 ORDER BY `userid`');

echo "The record\n";
$m = [];
lives_enrol($m);
check($one('SELECT COUNT(*) FROM `v4_lives`') === 160 && $one("SELECT COUNT(*) FROM `v4_lives` WHERE `last` = ''") === 0, 'everybody has a row, and a last name in it');
$was = $m;
lives_enrol($m);
check($m === $was, 'and a second look finds nobody new');
check($one('SELECT COUNT(*) FROM `v4_lives` AS `l` INNER JOIN `users` AS `u` ON `u`.`userid` = `l`.`userid` WHERE `u`.`user_level` > 0') === 0, 'no player has one');
$ids = array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid'));
$kind = array_values(array_filter($ids, fn (int $id): bool => life_marries($id) && !life_likes($id)));
$not = array_values(array_filter($ids, fn (int $id): bool => !life_marries($id)));
check(count($kind) >= 24 && count($not) >= 20, 'some are the marrying kind and some are not', [count($kind), count($not)]);
// everybody the rest of this is about gets a name and a gender that are known
$called = ['Ada Alder', 'Bert Birchall', 'Cora Cinder', 'Dan Dolby', 'Etta Alder', 'Fred Birchall', 'Gwen Gorse', 'Hal Hewer', 'Ivy Inch', 'Jack Alder', 'Kit Birchall', 'Lew Alder', 'May Murk', 'Ned Nape', 'Olga Oxer', 'Pat Pell', 'Queenie Alder', 'Reg Birchall', 'Sal Sorley', 'Tom Tarn', 'Una Umber', 'Vic Vetch', 'Wyn Wold', 'Yan Yarl'];
$who = [];
foreach ($called as $n => $name) {
    [$id, $last] = [$kind[$n], explode(' ', $name)[1]];
    $db->exec('UPDATE `users` SET `username` = ?, `gender` = ? WHERE `userid` = ?', ["{$name} (resident)", $n % 2 === 0 ? 'Female' : 'Male', $id]);
    $db->exec('UPDATE `v4_lives` SET `last` = ? WHERE `userid` = ?', [$last, $id]);
    $who[strtolower(explode(' ', $name)[0])] = $id;
}
extract($who);
// nobody else has a name of theirs, or there would be a cousin more in the family on some days
$db->exec("UPDATE `v4_lives` SET `last` = CONCAT('Zz', `userid`) WHERE `userid` NOT IN (" . implode(', ', $who) . ')');
check(life_last('Ada Alder (resident)') === 'Alder' && life_last("Ann O'Dell (resident)") === 'ODell' && strlen(life_last(str_repeat('x', 60))) === 24, 'a last name is the last word, letters only, and no longer than its column');
foreach (['is closing Smith and Daughter, and leaving the trade to others' => 'closed Smith and Daughter, and left the trade to others', 'opened The Long Pan, a garage, and is looking for people' => 'opened The Long Pan, a garage', 'is wanted on every street in the city' => 'was wanted on every street in the city'] as $new => $old) {
    check(life_past($new) === $old, "\"{$old}\"", life_past($new));
}
$odd = [];
foreach (['out', 'petition', 'survives'] as $kind) {
    foreach (hall_stump()[$kind] as $line) {
        $said_so = life_past(trim(strtr($line, ['{who}' => '', '{city}' => 'Old Quay'])));
        preg_match('/^(is|has|been|given|gone|says)\b/', $said_so) ? $odd[] = $said_so : null;
    }
}
check(!$odd, 'whatever is said of a Don reads as something that happened', $odd);
check(life_past('is ' . MCC_DONS_HEAD . ' no longer. Ada Vale (resident) is out in Old Quay.') === 'stopped being ' . MCC_DONS_HEAD, 'and a line of a life does not speak of its owner by name');
check(life_past('and Bert Birchall (resident) have a feud on. 5 fights so far') === 'fell out with Bert Birchall for good' && life_past('has beaten Bert (resident) for the third time running. It stands at 3 to 1') === 'beat Bert for the third time running. It stood at 3 to 1', 'news is told as something that happened', life_past('has beaten Bert (resident) for the third time running. It stands at 3 to 1'));
for ($n = 0; $n < 30; $n++) {
    life_note($olga, $n === 3 ? 'wed' : 'want', "line {$n}");
}
check($one('SELECT COUNT(*) FROM `v4_life_lines` WHERE `userid` = ?', [$olga]) === MCC_LIFE_LINES && str_contains($said($olga), 'line 3 ') && str_contains($said($olga), 'line 29') && !str_contains($said($olga), 'line 4 '), 'a life has room for so many lines, and the smaller and older go first', $said($olga));
$db->exec('DELETE FROM `v4_life_lines`');
resident_news('want', $olga, 'has done a small thing', 1, 1);
resident_news('fight', $olga, 'has beaten somebody', 1, 3);
check($said($olga) === '', 'small news and passing fights are not part of a life', $said($olga));
$db->exec('DELETE FROM `v4_resident_news`');
$db->insert('v4_resident_news', ['at' => 5000, 'kind' => 'want', 'a' => $olga, 'big' => 2, 'text' => 'has paid off the piano']);
$db->insert('v4_resident_news', ['at' => 6000, 'kind' => 'want', 'a' => 2, 'big' => 2, 'text' => 'is a player']);
$m = [];
lives_remember($m);
check($m['told'] === 0 && $m['tell'] > 0 && $said($olga) === '', 'how far the old news goes is settled before the first of it is told');
lives_remember($m);
lives_remember($m);
check($said($olga) === 'paid off the piano' && $m['told'] === -1 && $one('SELECT COUNT(*) FROM `v4_life_lines`') === 1 && $one('SELECT `at` FROM `v4_life_lines`') === 5000, 'what the news still knows from before is told once, with its own date, and of residents only', $m);
$db->exec('DELETE FROM `v4_life_lines`');

echo "Courting\n";
$now = time();
$eve = fn (int $id, int $at): bool => $db->transaction(fn (): bool => resident_as($user($id), fn (): bool => life_evening($row($id), $user($id), $at)));
check(!life_could(['userid' => 1, 'gender' => 'Male', 'last' => 'A', 'house' => 0, 'spouse' => 0, 'gone' => 0], ['userid' => 1, 'gender' => 'Male', 'last' => 'B', 'house' => 0, 'spouse' => 0, 'gone' => 0]), 'nobody marries themselves');
$two = fn (int $a, int $b): bool => life_could(...array_values(array_map(fn (int $x): array => $life($x) + $user($x), [$a, $b])));
check($two($ada, $bert) && !$two($ada, $jack) && !$two($ada, $cora), 'two may marry; not two of one name, and not two who would not have each other');
check($eve($not[0], $now) === false && $life($not[0])['sweet'] === '0' || (int)$life($not[0])['sweet'] === 0, 'those who are not the marrying kind spend no evening on it');
$db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 1, `met` = ? WHERE `userid` IN (?, ?)', [$ada, $bert, $ada, $now, $ada, $bert]);
check(!$eve($ada, $now + 60) && (int)$life($ada)['warmth'] === 1, 'one evening at a time');
for ($n = 1; $n < MCC_LIFE_EVENINGS; $n++) {
    $eve($n % 2 ? $ada : $bert, $now + $n * MCC_LIFE_MEET);
}
check((int)$life($ada)['warmth'] === MCC_LIFE_EVENINGS && (int)$life($bert)['warmth'] === MCC_LIFE_EVENINGS && (int)$life($ada)['spouse'] === 0, 'a few evenings, whoever asks');
$cash = [$one('SELECT `money` FROM `users` WHERE `userid` = ?', [$ada]), $one('SELECT SUM(`money`) FROM `users`')];
check($eve($ada, $now + 9 * MCC_LIFE_MEET) && (int)$life($ada)['spouse'] === $bert && (int)$life($bert)['spouse'] === $ada && (int)$life($ada)['sweet'] === 0, 'and they marry, both ways round');
check($cash[0] - $one('SELECT `money` FROM `users` WHERE `userid` = ?', [$ada]) === intdiv($cash[0], MCC_LIFE_RING[1]) && $cash[1] - $one('SELECT SUM(`money`) FROM `users`') === intdiv($cash[0], MCC_LIFE_RING[1]), 'the ring is paid for out of one pocket, and the money goes to nobody');
check($said($ada) === 'married Bert Birchall' && $said($bert) === 'married Ada Alder' && $news('wed') === 1, 'it is a line in both their lives', $said($ada));
check(!$two($ada, $dan) && !$db->transaction(fn (): bool => life_wed($ada, $dan)) && (int)$life($bert)['spouse'] === $ada, 'nobody is married twice');
$db->exec('UPDATE `users` SET `location` = 2 WHERE `userid` = ?', [$bert]);
check(!$eve($ada, $now + 20 * MCC_LIFE_MEET), 'no evening with somebody who is in another city');
$db->exec('UPDATE `users` SET `location` = 1 WHERE `userid` = ?', [$bert]);
$db->exec('UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 4, `met` = 1 WHERE `userid` IN (?, ?)', [$wyn, $yan, $wyn, $wyn, $yan]);
check(!$eve($wyn, $now) && (int)$life($wyn)['sweet'] === 0 && (int)$life($yan)['sweet'] === 0 && (int)$life($wyn)['spouse'] === 0, 'two who have not managed an evening in a month have let it go');

// somebody new, picked out of whoever is about: only two are free
$db->exec('UPDATE `v4_lives` SET `spouse` = -1 WHERE `userid` NOT IN (?, ?)', [$gwen, $hal]);
check($eve($gwen, $now) && (int)$life($gwen)['sweet'] === $hal && (int)$life($hal)['sweet'] === $gwen, 'one of the marrying kind finds the one other in the city who is free');
life_apart($gwen);
$db->exec('UPDATE `v4_lives` SET `spouse` = 0 WHERE `spouse` = -1');
$db->exec('UPDATE `v4_lives` SET `house` = IF(`userid` = ?, 9001, 9002) WHERE `userid` IN (?, ?)', [$gwen, $gwen, $hal]);
$db->exec('UPDATE `users` SET `level` = 62 WHERE `userid` = ?', [$hal]);
check(life_match($user($gwen), $life($gwen)) === $hal, 'somebody of a house looks among the other houses first, with the whole city to choose from');
$db->exec('UPDATE `users` SET `level` = 40 WHERE `userid` = ?', [$hal]);
$db->exec('UPDATE `v4_lives` SET `house` = 0');
$db->exec('UPDATE `v4_lives` SET `spouse` = IF(`userid` = ?, ?, ?), `wed` = ?, `warmth` = 3 WHERE `userid` IN (?, ?)', [$ada, $bert, $ada, $now, $ada, $bert]);

echo "Parting\n";
$feud = fn (int $a, int $b) => $db->run("REPLACE INTO `v4_resident_ties` (`a`, `b`, `kind`, `at`) VALUES (?, ?, 'feud', ?)", [min($a, $b), max($a, $b), time()]);
$feud($ada, $bert);
$db->exec('UPDATE `v4_lives` SET `warmth` = -3 WHERE `userid` IN (?, ?)', [$ada, $bert]);
check($eve($ada, $now + 30 * MCC_LIFE_MEET) && (int)$life($ada)['spouse'] === 0 && (int)$life($bert)['spouse'] === 0 && str_contains($said($bert), 'parted from Ada Alder, after one fight too many'), 'a feud between the two of them ends it', $said($bert));
check(MCC_LIFE_WARM[0] >= -3 && MCC_LIFE_WARM[1] > 3, 'a marriage starts between the two ends of what it can be');
check((int)$row($ada)['rival'] === $bert && (int)$row($bert)['rival'] === $ada, 'and it is not forgotten');
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('UPDATE `v4_residents` SET `rival` = 0');

echo "Houses\n";
$db->exec('DELETE FROM `v4_firms` WHERE `npc` = 1');
check(great_want(1000) === 25 && great_want(10000) === MCC_GREAT_MOST && great_want(39) === 0, 'one house for so many people, and no more than can be known by name');
check(great_size(0) === MCC_GREAT_ROOM[0] && great_size(9999) === MCC_GREAT_ROOM[1], 'how many it holds goes by what it is worth, inside its bounds');
check($db->transaction(fn (): bool => life_wed($ada, $dan)), 'Ada marries Dan');
$A = great_found($ada);
check($A > 0 && $house($A)['name'] === 'Alder' && (int)$house($A)['head'] === $ada && (int)$life($dan)['house'] === $A && $life($dan)['kin'] === 'wed' && (int)$life($dan)['parent'] === $ada, 'a house is founded, and whoever they are married to is of it');
check(great_found($etta) === 0, 'there is one door for a name');
$people = great_people($A);
check(great_place($people, $ada, $ada, 40) === ['sibling', $ada] && great_place($people, $ada, $ada, 15) === ['cousin', $ada] && great_place($people, $ada, $ada, 5) === ['grown', $ada], 'the tree has a place for people of the name, by how far apart their levels are', great_place($people, $ada, $ada, 5));
$room = $house($A);
while (great_take_in($house($A), great_people($A), 1)) {
    if ($one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$A]) > 8) {
        break;
    }
}
check($one("SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ? AND `last` <> 'Alder' AND `kin` <> 'wed'", [$A]) === 0 && (int)$life($etta)['house'] === $A, 'only people of the name are taken in');
$B = great_found($bert);
great_join($B, $fred, 'sibling', $bert);
great_join($B, $kit, 'cousin', $bert);
great_join($B, $reg, 'grown', $fred);
$db->exec("UPDATE `v4_great` SET `standing` = 60 WHERE `id` = ?", [$A]);
check($db->transaction(fn (): bool => life_wed($etta, $fred)) && $tie($A, $B)['kind'] === 'kin' && (int)$life($fred)['house'] === $A && $life($fred)['kin'] === 'wed', 'a wedding between two houses makes them kin, and one of the two moves to the greater');
check((int)$life($reg)['parent'] === $bert && $life($reg)['kin'] === 'kin', 'whoever hung from the one who went hangs from the one above');
check(great_backs($ada, [$bert, $etta, $gwen, 2]) === [$etta => 3, $bert => 2] || great_backs($ada, [$bert, $etta, $gwen, 2]) == [$etta => 3, $bert => 2], 'a house backs its own first and its kin second, and leaves everybody else alone, players too', great_backs($ada, [$bert, $etta, $gwen, 2]));
check(great_backs($gwen, [$ada]) === [] && great_backs($ada, []) === [], 'somebody with no house backs nobody');
$db->exec("UPDATE `v4_residents` SET `temper` = 'hot' WHERE `userid` = ?", [$etta]);
check($db->transaction(fn (): bool => life_part($etta)) && $tie($A, $B)['kind'] === 'feud' && $tie($A, $B)['why'] === 'parted' && (int)$life($fred)['house'] === $B, 'a parting that ended badly is a feud between the houses, and whoever married in goes home', $tie($A, $B));
check(great_backs($ada, [$bert]) == [$bert => -2], 'and now they vote against each other');

echo "A feud\n";
$living = fn (int $h): array => array_filter(great_people($h), fn (array $p): bool => (int)$p['gone'] === 0);
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
check(great_grudge($house($A), $living($A)) && $one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `v4_lives` AS `x` ON `x`.`userid` = `r`.`userid` INNER JOIN `v4_lives` AS `y` ON `y`.`userid` = `r`.`rival` WHERE `x`.`house` = ? AND `y`.`house` = ?', [$A, $B]) === 1, 'the grudge goes round the family');
check($one('SELECT COUNT(*) FROM `v4_residents` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`rival` WHERE `u`.`user_level` > 0') === 0, 'and never lands on a player');
// a second feud, and nobody is called away from the first to it
$X = $db->insert('v4_great', ['name' => 'Xed', 'crest' => $house($A)['crest'], 'founder' => $ivy, 'head' => $ivy, 'made' => time(), 'worn' => time()]);
great_join($X, $ivy, 'first', 0);
great_tie_set($A, $X, 'feud', 'war', $ada, $ivy);
$db->exec('UPDATE `v4_residents` SET `rival` = 0');
for ($n = 0; $n < 12; $n++) {
    great_grudge($house($A), $living($A));
}
$on = array_count_values(array_map(fn (array $p): int => (int)$life((int)$p['rival'])['house'], array_filter($living($A), fn (array $p): bool => (int)$p['rival'] > 0)));
check(($on[$B] ?? 0) === 3 && ($on[$X] ?? 0) === min(3, count($living($A)) - 3) && !great_grudge($house($A), $living($A)), 'a house with two feuds has people at both, and they stay at it', $on);
$db->exec('DELETE FROM `v4_great_ties` WHERE `a` = ? OR `b` = ?', [$X, $X]);
$db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `rival` = ?', [$ivy]);
great_leave($ivy);
$db->exec('DELETE FROM `v4_great` WHERE `id` = ?', [$X]);
great_fought($ada, $gwen);
check((int)$tie($A, $B)['won_a'] + (int)$tie($A, $B)['won_b'] === 0, 'a fight with somebody else is not part of it');
$fame = (int)$house($A)['fame'];
for ($n = 1; $n < MCC_GREAT_LEAD; $n++) {
    great_fought($ada, $bert);
}
check(!great_settle($house($A)) && $tie($A, $B)['kind'] === 'feud', 'it goes on until one is far enough ahead');
great_fought($jack, $kit);
check($db->transaction(fn (): bool => great_settle($house($A))) && $tie($A, $B)['kind'] === 'past' && (int)$house($A)['fame'] > $fame && (int)$house($B)['fame'] < 0, 'then it is won, and the name of one goes up and of the other down', [$house($A)['fame'], $house($B)['fame']]);
check(!array_filter(great_ties($A), fn (array $t): bool => $t['house'] === $B) && great_backs($ada, [$bert]) === [], 'what is past is not held against anybody');
check($one('SELECT COUNT(*) FROM `v4_residents` WHERE `rival` > 0') === 0, 'and nobody is left with the grudge');
$feud($ada, $bert);
check(!great_fall_out($house($A)), 'two houses who have had it out let it lie');
$db->exec("UPDATE `v4_great_ties` SET `at` = 1 WHERE `kind` = 'past'");
check(great_fall_out($house($A)) && $tie($A, $B)['why'] === 'blood', 'for a time: then two who cannot leave each other alone begin another');
// a turn spent on it
$db->exec('UPDATE `v4_residents` SET `rival` = ? WHERE `userid` = ?', [$bert, $jack]);
$db->exec('UPDATE `users` SET `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0, `location` = 1 WHERE `user_level` = 0');
$turn = fn (): bool => $db->transaction(fn (): bool => resident_as($user($jack), fn (): bool => great_grievance($row($jack), $user($jack))));
$energy = (int)$user($jack)['energy'];
check($turn() && (int)$user($jack)['energy'] < $energy, 'one of the family goes and has it out with the one they cannot stand');
$db->exec('UPDATE `users` SET `hp` = `maxhp`, `energy` = `maxenergy`, `hospital` = 0, `jail` = 0 WHERE `user_level` = 0');
$db->exec("UPDATE `v4_great_ties` SET `kind` = 'past'");
check(!$turn(), 'but not when it is over');
$db->exec("UPDATE `v4_great_ties` SET `kind` = 'feud', `won_a` = 0, `won_b` = 0");
check((int)$tie($A, $B)['won_a'] === 0 && great_settle($house($A), time() + MCC_GREAT_COLD + 60) && $tie($A, $B)['kind'] === 'past', 'which is forgotten when nobody raises a hand');
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('DELETE FROM `v4_great_ties`');
$db->exec('UPDATE `v4_great` SET `standing` = 40, `city` = 1');
check(!great_fall_out($house($A)) && great_fall_out($house($A), true) && $tie($A, $B)['why'] === 'first', 'two names of one weight in one city are a cause, but not at every turn');
great_peace($A, $B);
$db->exec('DELETE FROM `v4_great_ties`');
$db->exec('UPDATE `v4_great` SET `standing` = 10');
check(!great_fall_out($house($A), true), 'and small ones have better things to do');
for ($n = 0; $n < MCC_GREAT_FEUDS[0]; $n++) {
    great_tie_set(9000 + 2 * $n, 9001 + 2 * $n, 'feud', 'war', 0, 0);
}
check(!great_feud($house($A), $house($B), 'war', $ada, $bert), 'there is only so much of it in a city');
$db->exec('DELETE FROM `v4_great_ties` WHERE `a` >= 9000');

echo "Out, and together\n";
$db->exec("UPDATE `v4_lives` SET `spouse` = 0, `wed` = 0 WHERE `userid` IN (?, ?)", [$ada, $dan]);
great_leave($dan);
$feud($ada, $etta);
check($db->transaction(fn (): bool => great_rift($house($A), $living($A))) && (int)$life($etta)['house'] === 0 && (int)$life($ada)['house'] === $A, 'two of one house with a feud of their own cannot both stay, and the head does');
$db->exec('DELETE FROM `v4_resident_ties`');
$db->exec('UPDATE `v4_great` SET `standing` = IF(`id` = ?, 200, 10)', [$A]);
$X = $db->insert('v4_great', ['name' => 'Xed', 'crest' => $house($A)['crest'], 'founder' => $ivy, 'head' => $ivy, 'made' => time(), 'worn' => time()]);
great_tie_set($B, $X, 'feud', 'war', $bert, $ivy);
$db->exec('UPDATE `v4_great_ties` SET `won_a` = 7, `won_b` = 2, `began` = 1000, `at` = 2000 WHERE `a` = ? AND `b` = ?', [$B, $X]);
$n = [$one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$A]), $one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$B])];
check($db->transaction(fn (): bool => life_wed($ada, $bert)) && (int)$house($B)['ended'] > 0 && $one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$A]) === array_sum($n) && $one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$B]) === 0, 'when two heads marry there is one house');
check(array_map('intval', array_intersect_key($tie($A, $X), ['won_a' => 1, 'won_b' => 1, 'began' => 1, 'at' => 1])) === ['won_a' => 7, 'won_b' => 2, 'began' => 1000, 'at' => 2000], 'and it takes on the other\'s feud as that stood', $tie($A, $X));
$db->exec('DELETE FROM `v4_great_ties` WHERE `b` = ?', [$X]);
$db->exec('DELETE FROM `v4_great` WHERE `id` = ?', [$X]);
$up = function (int $id) use ($A): int {
    $all = great_people($A);
    for ($n = 0; isset($all[$id]) && $n < 50; $n++) {
        $id = (int)$all[$id]['parent'];
    }
    return $n < 50 ? $id : -1;
};
check(array_unique(array_map($up, array_keys(great_people($A)))) === [0], 'and one tree, with no knots in it');

great_leave($etta);
$db->exec('UPDATE `v4_great` SET `standing` = 200 WHERE `id` = ?', [$A]);
$feud($ada, $etta);
$in = $one('SELECT COUNT(*) FROM `v4_lives` WHERE `house` = ?', [$A]);
for ($n = 0; $n < 8; $n++) {
    great_take_in($house($A), great_people($A), 1);
}
check((int)$life($etta)['house'] === 0 && great_sore($etta, [$ada]) && !great_sore($etta, [$jack]), 'whoever was put out over a feud is not taken in again while it lasts');
$db->exec('DELETE FROM `v4_resident_ties`');

echo "Who comes after them\n";
great_turn($A);
check((int)$house($A)['head'] === $ada && (int)$house($A)['size'] === count($living($A)), 'a turn leaves the head where they were, and counts the house');
$db->exec('UPDATE `v4_great` SET `fame` = 100, `worn` = ?, `due` = ? WHERE `id` = ?', [time() - 86400, time() - 30, $A]);
great_turn($A);
$worn = (int)$house($A)['fame'];
great_turn($A);
check($worn === 95 && (int)$house($A)['fame'] === 95, 'a name wears once a day, whenever its turn was due', $house($A));
$db->exec('UPDATE `v4_great` SET `fame` = 0 WHERE `id` = ?', [$A]);
foreach (['gang' => ['has lost The Hands, which was broken in a war', 'has turned the key on The Hands', 'has moved on, and left The Hands to Bert'], 'firm' => ['is closing The Long Pan, which nobody could find a good word for']] as $kind => $all) {
    foreach ($all as $text) {
        life_heard($kind, $ada, $text, 2);
    }
}
check((int)$house($A)['fame'] === 0, 'nobody thinks more of a family for what it has lost', $house($A)['fame']);
life_heard('gang', $ada, 'founded a gang: The Hands', 3);
check((int)$house($A)['fame'] === MCC_GREAT_DEEDS['gang'], 'but they do for what it has made');
$db->exec('UPDATE `v4_great` SET `fame` = 0 WHERE `id` = ?', [$A]);
$db->exec('UPDATE `users` SET `level` = 80 WHERE `userid` = ?', [$ada]);
$heir = life_pick($ada);
check($heir > 0 && (int)$life($heir)['house'] === $A && (int)$life($ada)['heir'] === $heir && str_contains($said($heir), 'was picked by Ada Alder to come after them'), 'the head picks one of the family');
// a gang of theirs, and a company
$gang = $db->insert('gangs', ['gangNAME' => 'The Test Hands (residents)', 'gangPREF' => 'TST', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $ada, 'gangVICEPRES' => $gwen, 'gangCAPACITY' => 20, 'gangAMENT' => '']);
$db->insert('v4_gang', ['gang' => $gang, 'week' => turf_week()]);
$charter = (string)array_key_first(resident_words()['gangs']);
$db->insert('v4_resident_gangs', ['gang' => $gang, 'charter' => $charter, 'city' => 1, 'made' => 1, 'feud' => time() + 86400, 'size' => 6, 'due' => time() + 86400]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (?, ?, ?, ?)', [$gang, $ada, $gwen, $hal, $ivy]);
// which gang they would join: the family's, though another is as good
$joiner = (int)array_key_first(array_diff_key($living($A), [$ada => 1, $heir => 1]));
$db->exec("UPDATE `v4_resident_gangs` SET `members` = 4, `near` = 40 WHERE `gang` = ?", [$gang]);
$twin = $db->insert('gangs', ['gangNAME' => 'The Twin Hands (residents)', 'gangPREF' => 'TWN', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $una, 'gangVICEPRES' => $tom, 'gangCAPACITY' => 20, 'gangAMENT' => '']);
$db->insert('v4_gang', ['gang' => $twin, 'week' => turf_week()]);
$plain = fn (int $g): string => resident_charter_make('kind', 40, 1) . str_pad(base_convert((string)$g, 10, 36), 6, '0', STR_PAD_LEFT);       // the two are alike in all but name
$db->insert('v4_resident_gangs', ['gang' => $twin, 'charter' => $plain($twin), 'city' => 1, 'made' => 1, 'feud' => time() + 86400, 'size' => 6, 'due' => time() + 86400, 'members' => 4, 'near' => 40]);
$db->exec('UPDATE `v4_resident_gangs` SET `charter` = ? WHERE `gang` = ?', [$plain($gang), $gang]);
$db->exec('UPDATE `users` SET `level` = 40, `username` = ? WHERE `userid` = ?', ['Mo Nobody (resident)', $joiner]);
$db->exec('UPDATE `v4_residents` SET `rival` = 0 WHERE `userid` = ?', [$joiner]);
$db->transaction(fn (): bool => resident_club_join($row($joiner), $user($joiner), resident_club($joiner)));
check((int)$user($joiner)['gang'] === $gang, 'somebody of a house joins the gang one of theirs runs, before another as good', [$joiner, $user($joiner)['gang'], $gang, $twin]);
$db->exec('UPDATE `users` SET `gang` = 0, `username` = ? WHERE `userid` = ?', [$called[array_search($joiner, array_values($who), true)] . ' (resident)', $joiner]);
$db->exec('DELETE FROM `gangs` WHERE `gangID` = ?', [$twin]);
$db->exec('DELETE FROM `v4_resident_gangs` WHERE `gang` = ?', [$twin]);
$db->exec('UPDATE `v4_resident_gangs` SET `charter` = ? WHERE `gang` = ?', [$charter, $gang]);
$firm = resident_firm_open('stand');
$db->exec('UPDATE `v4_firms` SET `owner` = ? WHERE `id` = ?', [$ada, $firm]);
check($firm > 0 && life_holds($ada) === ['gang' => $gang, 'firm' => $firm, 'house' => $A], 'she has a gang, a company and a house');
$rich = $one('SELECT SUM(`money`) FROM `users` WHERE `user_level` > 0');
$db->exec('UPDATE `v4_residents` SET `came` = 1 WHERE `userid` = ?', [$ada]);
// the heir is not up to the trade, and there is no gang: she does not go and leave it to close
$db->exec("UPDATE `v4_firms` SET `kind` = 'casino' WHERE `id` = ?", [$firm]);
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$gwen, $gang]);
check(life_retire() === 0 && (int)$row($ada)['state'] === 1 && $one('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$firm]) === $ada, 'nobody retires and leaves a company to close because of whom they picked');
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangID` = ?', [$ada, $gang]);
// a player works there, and the heir is not up to the trade: nobody goes, and nothing is half handed over
$db->run("INSERT INTO `v4_firm_staff` (`userid`, `firm`, `post`, `wage`, `since`) VALUES (2, ?, 'hand', 1, 1)", [$firm]);
$db->exec("UPDATE `v4_firms` SET `kind` = 'casino' WHERE `id` = ?", [$firm]);
$was = [$said($ada), $said($heir), $user($heir)['gang'], $row($heir)['home']];
check(life_retire() === 0 && $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]) === $ada && (int)$row($ada)['state'] === 1 && [$said($ada), $said($heir), $user($heir)['gang'], $row($heir)['home']] === $was, 'somebody who cannot go yet keeps the chair, and nothing is said');
$db->exec("UPDATE `v4_firms` SET `kind` = 'stand' WHERE `id` = ?", [$firm]);
$db->exec('DELETE FROM `v4_firm_staff` WHERE `userid` = 2');
$db->exec('UPDATE `v4_residents` SET `home` = 2 WHERE `userid` = ?', [$heir]);
foreach ([$ada => 700000, $heir => 20000] as $id => $sum) {
    resident_means_keep(['userid' => $id, 'saved' => $sum, 'worth' => $sum, 'at' => time(), 'next' => time() + 12 * 86400, 'opened' => 0, 'failed' => 0]);
}
check(life_retire() === $ada && (int)$row($ada)['state'] === 2 && (int)$life($ada)['gone'] > 0 && (int)$life($ada)['house'] === $A, 'after all these years she hangs up her coat, and her picture stays on the wall');
check($one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]) === $heir && $one('SELECT `gang` FROM `users` WHERE `userid` = ?', [$heir]) === $gang && $one('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$firm]) === $heir && $one("SELECT COUNT(*) FROM `v4_firms` WHERE `id` = ? AND `state` <> 'closed'", [$firm]) === 1 && (int)$row($heir)['home'] === 1, 'the gang and the company are the heir\'s, as they stood, and they live where the gang does');
$has = resident_means($heir, (int)$user($heir)['level']);
check(abs($has['saved'] - 720000) < 5000 && $one('SELECT COUNT(*) FROM `v4_resident_means` WHERE `userid` = ?', [$ada]) === 0, 'with what she had put by, once', $has);
check($has['next'] < strtotime(date('Y-m-d') . ' +1 day') + ((int)$row($heir)['starts'] + MCC_RESIDENT_AWAKE) * 3600, 'and is in to see to the place the next day', $has['next'] - time());        // some start late, and their day runs into the one after
check(str_contains($said($heir), 'was left') && str_contains($said($heir), 'by Ada Alder') && str_contains($said($ada), 'hung up their coat'), 'and both lives say so', [$said($ada), $said($heir)]);
check($one('SELECT SUM(`money`) FROM `users` WHERE `user_level` > 0') === $rich, 'no player is a cent better off for it');
great_turn($A);
check((int)$house($A)['head'] === $heir && (int)$life($ada)['heir'] === 0 && (int)$life($bert)['spouse'] === 0, 'the house has its new head, and the widower is free', $house($A));

echo "To a cell\n";
check(life_fall($heir) === 0, 'nobody goes down who has nobody to leave the chair to');
$db->exec('UPDATE `v4_lives` SET `heir` = ? WHERE `userid` = ?', [$gwen, $heir]);
$db->exec('UPDATE `users` SET `level` = 24 WHERE `userid` = ?', [$heir]);
check(life_fall($heir) === 0, 'nor anybody small');
$db->exec('UPDATE `users` SET `level` = 50 WHERE `userid` = ?', [$heir]);
$db->insert('v4_resident_jobs', ['resident' => $heir, 'userid' => 2, 'kind' => 'visit', 'state' => 'open'] + array_diff_key(array_fill_keys(array_column($db->all("SELECT `COLUMN_NAME` FROM `information_schema`.`COLUMNS` WHERE `TABLE_SCHEMA` = DATABASE() AND `TABLE_NAME` = 'v4_resident_jobs' AND `COLUMN_DEFAULT` IS NULL AND `IS_NULLABLE` = 'NO' AND `EXTRA` NOT LIKE '%auto%'"), 'COLUMN_NAME'), 1), ['resident' => 1, 'userid' => 1, 'kind' => 1, 'state' => 1]));
check(life_fall($heir) === 0, 'nor while a player has a job on for them');
$db->exec('DELETE FROM `v4_resident_jobs`');
$db->insert('v3_bounties', ['target' => $heir, 'placer' => 2, 'amount' => 5000, 'status' => 'open', 'placed' => time(), 'ends' => time() + 86400]);
check(life_fall($heir) === 0, 'nor while there is a price on them that somebody may be hunting for');
$db->exec('DELETE FROM `v3_bounties`');
$f = (int)$house($A)['fame'];
check(life_fall($heir) === $heir && (int)$user($heir)['jail'] === MCC_LIFE_FALL[2] && $one('SELECT `gangPRESIDENT` FROM `gangs` WHERE `gangID` = ?', [$gang]) === $gwen, 'whoever ran the gang is a convict, and their pick has the chair');
check($one('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$firm]) === $heir && (int)$house($A)['fame'] < $f && str_contains($said($heir), 'to a cell'), 'the company stays theirs, and the family\'s name has suffered');
$db->exec('UPDATE `users` SET `jail` = 0');
lives_heirs();
$next = (int)$life($heir)['heir'];
check($next !== $gwen, 'who has the chair by now is not waiting for the rest', $next);
// whoever cannot take it is let go, whatever the reason
$with = function (int $id, int $pick, string $what) use ($db, $life): void {
    $db->exec('UPDATE `v4_lives` SET `heir` = 0');
    $db->exec('UPDATE `v4_lives` SET `heir` = ? WHERE `userid` = ?', [$pick, $id]);
    lives_heirs();
    check((int)$life($id)['heir'] !== $pick, $what);
};
$level = (int)$user($hal)['level'];
$db->exec('UPDATE `users` SET `level` = 5 WHERE `userid` = ?', [$hal]);
$db->exec("UPDATE `v4_firms` SET `kind` = 'casino' WHERE `id` = ?", [$firm]);
$with($heir, $hal, 'so does one who is not up to the trade');
$db->exec("UPDATE `v4_firms` SET `kind` = 'stand' WHERE `id` = ?", [$firm]);
$db->exec('UPDATE `users` SET `level` = ?, `gang` = 9999 WHERE `userid` = ?', [$level, $hal]);
$with($gwen, $hal, 'and one who has joined another gang since');
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` = ?', [$gang, $hal]);
$db->run("INSERT INTO `v4_firms` (`owner`, `npc`, `state`, `kind`, `name`) SELECT ?, 1, `state`, `kind`, 'Stuck' FROM `v4_firms` WHERE `id` = ?", [$hal, $firm]);
$with($heir, $hal, 'and one with a company of their own');
$db->exec("DELETE FROM `v4_firms` WHERE `name` = 'Stuck'");
$db->exec('UPDATE `v4_lives` SET `heir` = 0');
// a dozen with nobody to pick do not keep the rest from it
$db->exec('UPDATE `users` SET `level` = 30 WHERE `userid` = ?', [$hal]);
$db->exec('UPDATE `users` SET `level` = 50 WHERE `userid` = ?', [$gwen]);
$stuck = array_slice(array_diff(array_map('intval', array_column($db->all('SELECT `userid` FROM `v4_residents` WHERE `state` = 1 ORDER BY `userid`'), 'userid')), $who), 0, 14);
foreach ($stuck as $id) {
    $db->run('INSERT INTO `v4_firms` (`owner`, `npc`, `state`, `kind`, `name`) SELECT ?, 1, `state`, `kind`, ? FROM `v4_firms` WHERE `id` = ?', [$id, "Stuck {$id}", $firm]);
    $db->exec('UPDATE `users` SET `level` = 90 WHERE `userid` = ?', [$id]);
}
for ($n = 0; $n < 40 && (int)$life($gwen)['heir'] === 0; $n++) {
    lives_heirs();
}
check((int)$life($gwen)['heir'] > 0, 'however many have nobody to pick, the rest have their turn');
$db->exec("DELETE FROM `v4_firms` WHERE `name` LIKE 'Stuck %'");
$db->exec('UPDATE `users` SET `level` = 40 WHERE `userid` IN (' . implode(', ', [$hal, $gwen, ...$stuck]) . ')');
$db->exec('UPDATE `v4_lives` SET `heir` = 0');

echo "Gangs of two houses\n";
$C = great_found($gwen);
$other = $db->insert('gangs', ['gangNAME' => 'The Other Hands (residents)', 'gangPREF' => 'OTH', 'gangDESC' => '', 'gangRESPECT' => 100, 'gangPRESIDENT' => $tom, 'gangVICEPRES' => $una, 'gangCAPACITY' => 20, 'gangAMENT' => '']);
$db->insert('v4_gang', ['gang' => $other, 'week' => turf_week()]);
$db->insert('v4_resident_gangs', ['gang' => $other, 'charter' => (string)array_keys(resident_words()['gangs'])[1], 'city' => 1, 'made' => 1, 'feud' => time() + 86400, 'size' => 6, 'due' => time() + 86400]);
$db->exec('UPDATE `users` SET `gang` = ? WHERE `userid` IN (?, ?, ?, ?)', [$other, $tom, $una, $vic, $wyn]);
$D = great_found($tom);
check($C > 0 && $D > 0 && great_gangs($gang) === [], 'two gangs, led by two houses with nothing between them');
great_tie_set($C, $D, 'kin', 'wed', $gwen, $tom);
check(great_gangs($gang) === [$other => 'kin'] && !resident_gang_feud($gang, $gwen) && $one('SELECT COUNT(*) FROM `gangwars`') === 0, 'kin do not start on kin');
great_tie_set($C, $D, 'feud', 'first', $gwen, $tom);
check(great_gangs($other) === [$gang => 'feud'], 'and a feud is one from both sides');

echo "City Hall\n";
$db->exec('DELETE FROM `v4_great_ties`');
$db->exec('UPDATE `users` SET `level` = 60 WHERE `userid` IN (?, ?)', [$gwen, $tom]);
$stand = resident_firm_open('cart');
$db->exec('UPDATE `v4_firms` SET `owner` = ? WHERE `id` = ?', [$tom, $stand]);
$db->exec('UPDATE `v4_lives` SET `heir` = ? WHERE `userid` = ?', [$sal, $tom]);
$week = turf_week();
$db->run('REPLACE INTO `v4_hall_terms` (`city`, `week`, `userid`) VALUES (1, ?, ?)', [$week, $tom]);
foreach ([$tom, $gwen] as $id) {
    $db->run("REPLACE INTO `v4_hall_candidates` (`week`, `userid`, `city`, `pledge`, `policy`, `deposit`, `at`) VALUES (?, ?, 1, '', 'steady', 0, 1)", [$week, $id]);
}
$m = ['hall' => ['2001-W01.1']];
$f = [(int)$house($D)['fame'], $one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'heir' AND `field` = 'firm' AND `who` = ?", [$sal])];
lives_hall($m);
check($m['hall'] === ["{$week}.1"] && str_contains($said($tom), 'had the chair at City Hall in') && (int)$house($D)['fame'] === $f[0] + MCC_GREAT_DEEDS['hall'], 'office is a line in a life, and good for the name');
check($stand > 0 && $one('SELECT `owner` FROM `v4_firms` WHERE `id` = ?', [$stand]) === $sal && str_contains($said($tom), 'gave up the counter for City Hall'), 'a tycoon turned politician leaves the shop to whom they had picked', $said($tom));
check($one("SELECT COUNT(*) FROM `v4_power_log` WHERE `kind` = 'heir' AND `field` = 'firm' AND `who` = ?", [$sal]) === $f[1] + 1 && sway_of($sal) > 0, 'which is on the record, and counts for something');
check(($tie($C, $D)['why'] ?? '') === 'vote', 'the house that stood against them does not take it well');
// how houses vote: their own first, then kin, and not for the ones they do not speak to
great_tie_set($A, $D, 'kin', 'wed', $heir, $tom);
$sides = great_sides([$tom, 2, $gwen]);
$worth = fn (int $voter, int $for): int => $one('SELECT ' . ($sides[$for] ?? '0') . ' FROM `v4_residents` AS `r` LEFT JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` WHERE `r`.`userid` = ?', [$voter]);
$loner = $one('SELECT `userid` FROM `v4_lives` WHERE `house` = 0 AND `gone` = 0 ORDER BY `userid` LIMIT 1');
check(!isset($sides[2]) && [$worth($tom, $tom), $worth($heir, $tom), $worth($gwen, $tom), $worth($loner, $tom)] === [MCC_GREAT_VOTE['own'], MCC_GREAT_VOTE['kin'], -MCC_GREAT_VOTE['feud'], 0], 'a house votes for its own, and for kin, and not for the ones it does not speak to', [$sides, $worth($tom, $tom), $worth($heir, $tom), $worth($gwen, $tom)]);
$db->exec("DELETE FROM `v4_great_ties` WHERE `kind` = 'kin'");
$was = $said($tom);
lives_hall($m);
check($said($tom) === $was, 'and all of it once');
$fame = (int)$house($D)['fame'];
life_heard('firm', $tom, 'closed Blue Air after 40 days', 3);
check($said($tom) === $was && (int)$house($D)['fame'] === $fame, 'a company is closed once, and nobody is thought more of for it');
resident_means_keep(['userid' => $tom, 'saved' => 900000000, 'worth' => 900000000, 'at' => time(), 'next' => 1, 'opened' => 0, 'failed' => 0]);
$db->exec('UPDATE `users` SET `hospital` = 0, `jail` = 0 WHERE `userid` = ?', [$tom]);
resident_firm_think($tom);
check($one('SELECT COUNT(*) FROM `v4_firms` WHERE `owner` = ?', [$tom]) === 0, 'a Don does not open another shop, however much they have put by');
$two = $db->row('SELECT `level`, `location`, `signedup` FROM `users` WHERE `userid` = 2');
$db->exec('UPDATE `users` SET `level` = 20, `location` = 1, `signedup` = ? WHERE `userid` = 2', [time() - 60 * 86400]);
$need = hall_recall_need((int)$one('SELECT `votes` FROM `v4_hall_terms` WHERE `week` = ? AND `city` = 1', [$week]));
for ($n = 1; $n < $need; $n++) {
    $db->run('INSERT IGNORE INTO `v4_hall_recall` (`week`, `voter`, `city`, `at`) VALUES (?, ?, 1, 1)', [$week, 900000 + $n]);
}
$out = hall_recall(2, 1);
$db->exec('UPDATE `users` SET `level` = ?, `location` = ?, `signedup` = ? WHERE `userid` = 2', array_values($two));
check($out['out'] && str_contains($said($tom), 'was thrown out of City Hall in') && (int)$house($D)['fame'] === max(MCC_GREAT_FAME[0], $fame + MCC_GREAT_DEEDS['fell']), 'thrown out by petition is a line too, and the family hears about it', [$out, $said($tom)]);
check($one('SELECT COUNT(*) FROM `v4_resident_sway` AS `s` INNER JOIN `users` AS `u` ON `u`.`userid` = `s`.`userid` WHERE `u`.`user_level` > 0') === 0, 'no player has any clout');

echo "A round\n";
$db->exec('UPDATE `v4_great` SET `due` = ?', [time() + 86400]);
$db->exec('UPDATE `v4_lives` SET `last` = ? WHERE `userid` = ?', ['Zebedee', $sal]);
$db->exec('UPDATE `v4_great` SET `ended` = 1 WHERE `id` = ?', [$C]);
$db->exec("UPDATE `v4_lives` SET `house` = 0, `kin` = '', `parent` = 0 WHERE `house` = ?", [$C]);
$db->exec("DELETE FROM `v4_great_ties` WHERE `a` = ? OR `b` = ?", [$C, $C]);
for ($n = 0; $n < 5; $n++) {
    great_round();
}
$new = $db->row('SELECT * FROM `v4_great` ORDER BY `id` DESC LIMIT 1');
check((int)$new['id'] > $D && array_filter(['gang' => life_holds((int)$new['head'])['gang'], 'firm' => life_holds((int)$new['head'])['firm']]) !== [], 'when none is due and there are too few, somebody with a gang or a company founds one', $new);
great_round();
check($one('SELECT MAX(`id`) FROM `v4_great`') === (int)$new['id'], 'and no more than there should be');

echo "Gone\n";
$db->exec("UPDATE `v4_lives` SET `sweet` = IF(`userid` = ?, ?, ?), `warmth` = 2 WHERE `userid` IN (?, ?)", [$may, $ned, $may, $may, $ned]);
resident_depart($may);
check((int)$life($ned)['sweet'] === 0 && (int)$life($may)['sweet'] === 0, 'nobody is left walking out with somebody who took the train');
great_tie_set($A, $D, 'feud', 'war', $heir, $tom);
$db->exec('UPDATE `v4_lives` SET `house` = 0 WHERE `house` = ? AND `userid` <> ?', [$A, $jack]);
$db->exec("UPDATE `v4_lives` SET `house` = ?, `parent` = 0 WHERE `userid` = ?", [$A, $jack]);
$db->exec('UPDATE `v4_great` SET `head` = ?, `made` = 1 WHERE `id` = ?', [$jack, $A]);
$db->exec('DELETE FROM `v4_firms` WHERE `owner` = ?', [$jack]);             // it may have been left to him
$db->exec('UPDATE `gangs` SET `gangPRESIDENT` = ? WHERE `gangPRESIDENT` = ?', [$hal, $jack]);
great_turn($A);
check((int)$house($A)['ended'] > 0 && (int)$life($jack)['house'] === 0 && $tie($A, $D) === null, 'a house of one with nothing to its name closes, and its quarrels with it');

// a widow who marries again is of the family in her own right
$db->exec("UPDATE `v4_lives` SET `house` = ?, `kin` = 'wed', `parent` = ?, `spouse` = 0, `sweet` = 0 WHERE `userid` = ?", [$D, $tom, $kit]);
$db->exec("UPDATE `v4_lives` SET `house` = 0, `kin` = '', `parent` = 0, `spouse` = 0, `sweet` = 0 WHERE `userid` = ?", [$lew]);
$db->exec('UPDATE `v4_great` SET `standing` = 100 WHERE `id` = ?', [$D]);
check($db->transaction(fn (): bool => life_wed($kit, $lew)) && $life($kit)['kin'] === 'kin' && $life($lew)['kin'] === 'wed' && (int)$life($lew)['parent'] === $kit, 'a widow who marries again is nobody else\'s wife', [$life($kit), $life($lew)]);
$db->transaction(fn (): bool => life_part($kit));
check((int)$life($kit)['house'] === $D && (int)$life($lew)['house'] === 0, 'and when they part, only the one who married in goes', [$life($kit), $life($lew)]);
// the last of them takes the train: nobody waits for a turn that may not come
$db->exec('UPDATE `v4_lives` SET `house` = 0 WHERE `house` = ? AND `userid` <> ?', [$D, $kit]);
$db->exec('UPDATE `v4_great` SET `head` = ? WHERE `id` = ?', [$kit, $D]);
resident_depart($kit);
check((int)$house($D)['ended'] > 0 && $one('SELECT COUNT(*) FROM `v4_great_ties` WHERE `a` = ? OR `b` = ?', [$D, $D]) === 0, 'a house closes behind the last of it, with no residents left to see to it');

$after = $db->all('SELECT * FROM `users` WHERE `user_level` > 0 ORDER BY `userid`');
check($after == $players, 'through all of it, no player\'s row has changed', array_map(fn (array $a, array $b): array => array_diff_assoc($a, $b), $after, $players));
echo "\n", $failed ? "{$failed} failed\n" : "all good\n";
exit($failed ? 1 : 0);
