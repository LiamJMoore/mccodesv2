<?php
// Card games that players call for a set time, and who is asked to them (engine/mods/TablesCalls.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_table_calls` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `host` INT NOT NULL,
    `list` VARCHAR(5) NOT NULL DEFAULT 'asked',
    `gang` INT NOT NULL DEFAULT 0,
    `fee` INT UNSIGNED NOT NULL,
    `starts` INT UNSIGNED NOT NULL,
    `state` VARCHAR(5) NOT NULL DEFAULT 'open',
    `table_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `people` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `pot` INT UNSIGNED NOT NULL DEFAULT 0,
    `winner` INT NOT NULL DEFAULT 0,
    `won` INT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL,
    KEY `due` (`state`, `starts`),
    KEY `host` (`host`, `made`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one row for each person asked by name, and for each who has answered; `paid` is nought until they sit down
"CREATE TABLE IF NOT EXISTS `v4_table_guests` (
    `game` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `state` VARCHAR(5) NOT NULL DEFAULT 'asked',
    `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `place` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `prize` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`game`, `userid`),
    KEY `player` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"ALTER TABLE `v4_table_people` ADD COLUMN `called` INT UNSIGNED NOT NULL DEFAULT 0",
];
