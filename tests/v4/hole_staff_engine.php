<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/** What tests/v4/hole_staff.py needs from PHP: player 6 retires, is put back and retires again, twice over. Says as JSON what they held each time. */
chdir(dirname(__DIR__, 2));
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$MCC_BOOT = 'public';
require 'engine/boot.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}
$who = 6;
$db->exec('UPDATE `users` SET `money` = 0, `bankmoney` = -1, `cybermoney` = -1, `crystals` = 0, `jail` = 0, `hospital` = 0, `fedjail` = 0 WHERE `userid` = ?', [$who]);
$db->run("REPLACE INTO `v4_families` (`userid`, `name`, `crest`, `founded`, `born`) VALUES (?, 'Twice', '1-1-1-1', 1, 1)", [$who]);
$then = time() + MCC_FAMILY_COOL + 60;
$out = ['why' => [], 'has' => []];
for ($n = 0; $n < 3; $n++) {
    $db->exec('UPDATE `users` SET `level` = ? WHERE `userid` = ?', [MCC_FAMILY_LEVEL, $who]);
    family_forget($who);
    $out['why'][] = family_draft($who, ['trait' => family_open_traits([])[0], 'start' => [family_offers($who, 1, MCC_FAMILY_STARTS, 1)[0]], 'place' => array_key_first(MCC_FAMILY_PLACES), 'wish' => family_offers($who, 1, MCC_FAMILY_WISHES, 2)[0], 'name' => 'Heir Apparent', 'words' => '']);
    $out['why'][] = family_sign($who);
    $out['why'][] = family_retire($who, 1, (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = ?', [$who]), $then);
    $out['why'][] = family_undo((int)$db->value('SELECT MAX(`id`) FROM `v4_family_elders` WHERE `userid` = ?', [$who]), $then + $n);
    $row = $db->row('SELECT `money`, `crystals` FROM `users` WHERE `userid` = ?', [$who]);
    $out['has'][] = [(int)$row['money'], (int)$row['crystals']];
}
$out['why'] = array_values(array_filter($out['why']));
echo json_encode($out), "\n";
