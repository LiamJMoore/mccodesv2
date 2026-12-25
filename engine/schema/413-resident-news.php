<?php
// The residents' story book (resident_news(), engine/mods/ResidentLife.php), and what a residents' gang broken in a war used to leave behind.
// `a` did it, to `b`; `big` is how much of a story it is, and `wired` says that it has been on the Wire
return [
'CREATE TABLE IF NOT EXISTS `v4_resident_news` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `a` INT NOT NULL,
    `b` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `big` TINYINT NOT NULL DEFAULT 1,
    `text` VARCHAR(200) NOT NULL,
    `wired` TINYINT NOT NULL DEFAULT 0,
    KEY `at` (`at`),
    KEY `pick` (`wired`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// without it, changing one setting held every row of the table until the end of the transaction. Not unique: an old game may have a name twice
'ALTER TABLE `settings` ADD KEY `by_name` (`conf_name`(64))',
'DELETE `x` FROM `v4_resident_gangs` AS `x` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `x`.`gang` WHERE `g`.`gangID` IS NULL',
'UPDATE `users` AS `u` INNER JOIN `v4_residents` AS `r` ON `r`.`userid` = `u`.`userid` LEFT JOIN `gangs` AS `g` ON `g`.`gangID` = `u`.`gang` SET `u`.`gang` = 0, `u`.`daysingang` = 0 WHERE `u`.`user_level` = 0 AND `u`.`gang` > 0 AND `g`.`gangID` IS NULL',
];
