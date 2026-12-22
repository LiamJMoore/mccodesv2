<?php
// Residents: the computer-run people of the city. Each is a row in `users` with user_level 0, and these tables hold who they are
return [
'CREATE TABLE IF NOT EXISTS `v4_residents` (
    `userid` INT NOT NULL PRIMARY KEY,
    `state` TINYINT NOT NULL DEFAULT 1,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `trade` VARCHAR(12) NOT NULL,
    `temper` VARCHAR(12) NOT NULL,
    `ambition` VARCHAR(12) NOT NULL,
    `goal` INT UNSIGNED NOT NULL DEFAULT 1,
    `got` INT UNSIGNED NOT NULL DEFAULT 0,
    `starts` TINYINT UNSIGNED NOT NULL DEFAULT 8,
    `home` INT NOT NULL DEFAULT 1,
    `rival` INT NOT NULL DEFAULT 0,
    `doing` VARCHAR(12) NOT NULL DEFAULT "",
    `did_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `wins` INT UNSIGNED NOT NULL DEFAULT 0,
    `losses` INT UNSIGNED NOT NULL DEFAULT 0,
    `came` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `turn` (`state`, `due`),
    KEY `at_home` (`state`, `home`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what a resident gives and asks for each item; worked out from the shops and the recipes, engine/mods/ResidentTrade.php
'CREATE TABLE IF NOT EXISTS `v4_resident_prices` (
    `item` INT NOT NULL PRIMARY KEY,
    `bid` INT UNSIGNED NOT NULL DEFAULT 0,
    `ask` INT UNSIGNED NOT NULL DEFAULT 0,
    `cost` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what they do to the economy, a line a day for each kind
'CREATE TABLE IF NOT EXISTS `v4_resident_book` (
    `day` DATE NOT NULL,
    `kind` VARCHAR(16) NOT NULL,
    `n` INT UNSIGNED NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `kind`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// money one player has had from all the residents together in a day: it is capped
'CREATE TABLE IF NOT EXISTS `v4_resident_sales` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `spent` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`),
    KEY `old` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'resident_target', '120', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'resident_target')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'resident_paused', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'resident_paused')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'resident_marks', '{}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'resident_marks')",
];
