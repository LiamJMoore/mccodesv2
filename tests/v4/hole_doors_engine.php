<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    exit('Command line only.');
}
/**
 * What tests/v4/hole_doors.py needs from PHP.
 *   php hole_doors_engine.php guards                    the scripts of tests/ and tools/ whose first act is not to turn a visitor away
 *   php hole_doors_engine.php hold FIRST THEN           run FIRST in a transaction and say "held"; at a line on stdin run THEN and commit
 *   php hole_doors_engine.php papers                    player 2 names an heir, retires and is put back, with names that are not plain: JSON
 */
chdir(dirname(__DIR__, 2));
[, $what] = $argv;
if ($what === 'guards') {
    foreach (['tests', 'tools'] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() === 'php' && preg_match("/^<\?php\s+(?:declare\(strict_types=1\);\s*)?if \(PHP_SAPI !== 'cli'(?: \|\| [^{]*)?\) ?\{\s*(?:exit|die|http_response_code)\b/", php_strip_whitespace($f->getPathname())) !== 1) {
                echo $f->getPathname(), "\n";
            }
        }
    }
    exit;
}
if ($what === 'hold') {
    require 'config.php';
    $my = new mysqli($_CONFIG['hostname'], $_CONFIG['username'], $_CONFIG['password'], $_CONFIG['database']);
    $all = function (string $sql) use ($my): void {
        for ($my->multi_query($sql); ($my->store_result() || true) && $my->more_results(); $my->next_result()) {
        }
    };
    $my->begin_transaction();
    $all($argv[2]);
    echo "held\n";
    fgets(STDIN);
    $all($argv[3]);
    $my->commit();
    exit;
}

// papers
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
$MCC_BOOT = 'public';
require 'engine/boot.php';
while (ob_get_level() > 0) {
    ob_end_flush();
}
$db->exec('UPDATE `users` SET `level` = ?, `jail` = 0, `hospital` = 0 WHERE `userid` = 2', [MCC_FAMILY_LEVEL]);
$db->run("REPLACE INTO `v4_families` (`userid`, `name`, `crest`, `founded`, `born`) VALUES (2, 'Doors', '1-1-1-1', 1, 1)");
$name = fn (): string => (string)$db->value('SELECT `username` FROM `users` WHERE `userid` = 2');
$in = fn (string $heir): array => ['trait' => family_open_traits([])[0], 'start' => [family_offers(2, 1, MCC_FAMILY_STARTS, 1)[0]], 'place' => array_key_first(MCC_FAMILY_PLACES), 'wish' => family_offers(2, 1, MCC_FAMILY_WISHES, 2)[0], 'name' => $heir, 'words' => ''];
$out = ['tab' => family_draft(2, $in("Big\tAl")), 'plain' => family_draft(2, $in('Big Al'))];
$out['signed'] = family_sign(2);
$then = time() + MCC_FAMILY_COOL + 60;
$put = function (string $heir) use ($db): void {
    $p = json_decode((string)$db->value('SELECT `papers` FROM `v4_families` WHERE `userid` = 2'), true);
    $db->exec('UPDATE `v4_families` SET `papers` = ? WHERE `userid` = 2', [json_encode(['name' => $heir] + $p)]);
    family_forget(2);
};
$put("Big\tAl");
$out['old papers'] = family_retire(2, 1, $name(), $then);
$out['still'] = $name();
if ($out['old papers'] !== null) {
    $put('Big Al');
    $db->exec('UPDATE `users` SET `username` = ? WHERE `userid` = 2', ["Old\tHand"]);
    $out['retired'] = family_retire(2, 1, "Old\tHand", $then);
    $out['heir'] = $name();
    $out['undone'] = family_undo((int)$db->value('SELECT MAX(`id`) FROM `v4_family_elders` WHERE `userid` = 2'), $then);
    $out['back'] = $name();
}
echo json_encode($out), "\n";
