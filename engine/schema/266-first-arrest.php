<?php
// The first time that somebody is put away (engine/mods/Arrest.php): one row for each player, which is also the receipt for the two-minute
// sentence and for what they carried out. Whoever had been inside before this came has had their first time: they are written down as done
return [
"CREATE TABLE IF NOT EXISTS `v4_first_arrest` (
    `userid` INT NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    `way` TINYINT NOT NULL DEFAULT -1
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_first_arrest` (`userid`, `at`, `minutes`, `done`, `way`)
    SELECT `u`.`userid`, 0, 0, 1, -1 FROM `users` AS `u` LEFT JOIN `v4_inside` AS `i` ON `i`.`userid` = `u`.`userid` WHERE `u`.`jail` > 0 OR COALESCE(`u`.`jail_reason`, '') <> '' OR `i`.`sentences` > 0",
];
