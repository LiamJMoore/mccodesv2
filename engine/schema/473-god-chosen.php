<?php
// The chosen one, one at a time (engine/mods/GodChosen.php): `slot` is 1 for whoever it is now, and empty for those before. And how they stood, a few times a day
return [
'CREATE TABLE IF NOT EXISTS `v4_god_chosen` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` TINYINT DEFAULT NULL,
    `userid` INT NOT NULL,
    `since` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `staff` INT NOT NULL DEFAULT 0,
    `looked` INT UNSIGNED NOT NULL DEFAULT 0,
    `pic_was` TEXT NOT NULL,
    `pic_now` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `userid` (`userid`, `ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_god_looks` (
    `chosen` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `money` BIGINT NOT NULL DEFAULT 0,
    `level` SMALLINT NOT NULL DEFAULT 0,
    `clout` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `pic` TEXT NOT NULL,
    PRIMARY KEY (`chosen`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
