<?php
/**
 * LMCodes: a city for tests/v4/god_room.py to look at: god_boot.php's, with as many stories on as there may be, some that are over, somebody chosen, and names that are nasty to print.
 * The last line is JSON: who is who.
 */
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
require __DIR__ . '/god_boot.php';
$db->exec("UPDATE `users` SET `username` = '<i>Nib</i> O\\'Dare' WHERE `userid` = ?", [$ids[120]]);
$db->exec("UPDATE `gangs` SET `gangNAME` = '<b>Alder</b> & Sons (residents)' WHERE `gangID` = ?", [$A]);
foreach ([121, 122, 123] as $i) {
    $db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = ?', ['Twin Whitlock' . ['', ' II', ' III'][$i - 121], $ids[$i]]);
}
foreach ([124, 125] as $i) {
    $db->run("INSERT INTO `v4_lives` (`userid`, `last`) VALUES (?, 'Pendlebury') ON DUPLICATE KEY UPDATE `last` = 'Pendlebury'", [$ids[$i]]);
}
foreach (array_slice($ids, 200, 30) as $id) {                  // whoever is reached for: here for long enough to stand for something, and with something to lose
    $db->exec('UPDATE `users` SET `signedup` = ? WHERE `userid` = ?', [time() - 40 * 86400, $id]);
    $db->run('INSERT INTO `v4_resident_means` (`userid`, `saved`) VALUES (?, 400000) ON DUPLICATE KEY UPDATE `saved` = 400000', [$id]);
}
$now = time();
$no = [];
$do = function (string $key, int $id, int $other = 0, int $sum = 0) use (&$no): int {
    $x = god_args($id, $other);
    $options = god_powers()[$key]['options'];
    $r = god_do($key, $id, 1, $other, $options ? (string)array_key_first($options($x)) : '', $sum);
    $r['ok'] || $no[] = [$key, $id, $r['why']];
    return (int)($r['id'] ?? 0);
};
$old = [$do('bless', $ids[120]), $do('curse', $ids[130]), $do('match', $ids[131], $ids[132]), $do('ill', $ids[133])];
$gone = $do('bless', $ids[134]);
for ($t = $now; $t < $now + 6 * 86400; $t += 3 * 3600) {
    $turn($t);
}
foreach ($old as $act) {
    god_get($act)['ended'] > 0 || god_stop($act);
}
$db->exec('UPDATE `v4_residents` SET `state` = 0 WHERE `userid` = ?', [$ids[134]]);
for ($i = 0; $i < 45; $i++) {                                  // a book of more than one page
    $db->run("INSERT INTO `v4_god_acts` (`power`, `slot`, `who`, `other`, `arg`, `sum`, `title`, `began`, `next`, `ends`, `ended`, `how`, `staff`, `pic_was`, `pic_now`, `st`) SELECT `power`, NULL, `who`, `other`, `arg`, `sum`, `title`, `began` - ?, 0, `ends`, `ended` - ?, `how`, `staff`, `pic_was`, `pic_now`, `st` FROM `v4_god_acts` WHERE `id` = ?", [$i * 86400, $i * 86400, $old[$i % 4]]);
}
$db->exec('UPDATE `v4_god_beats` SET `at` = `at` - ?', [6 * 86400]);
$busy = $ids[140];
$on = [$do('bless', $busy), $do('rich', $busy, 0, 250000), $do('talent', $busy), $do('match', $ids[141], $ids[142]), $do('against', $ids[143], $ids[144])];
for ($i = 145; $i < 160 || $i < 200 && $one('SELECT COUNT(*) FROM `v4_god_acts` WHERE `ended` = 0') < MCC_GOD_AT_ONCE; $i++) {
    $do($i % 2 ? 'bless' : 'curse', $ids[$i]);
}
for ($t = time(); $t < time() + 86400; $t += 6 * 3600) {
    $turn($t);
}
$db->exec('UPDATE `v4_god_beats` SET `at` = LEAST(`at`, ?)', [time()]);
$c = god_choose($busy, 1);
echo "\n", json_encode(['ids' => $ids, 'old' => $old, 'on' => $on, 'busy' => $busy, 'nib' => $ids[120], 'gone' => $ids[134], 'chosen' => $c['ok'], 'no' => $no, 'live' => $one('SELECT COUNT(*) FROM `v4_god_acts` WHERE `ended` = 0'), 'keys' => array_keys(god_powers()), 'heavy' => array_keys(array_filter(god_powers(), fn (array $p): bool => (bool)$p['heavy']))], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
