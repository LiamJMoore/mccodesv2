<?php
// The living city: one row that holds the whole state of the powers (engine/mods/Living.php), what they did, and where each player stands
return ['CREATE TABLE IF NOT EXISTS `v4_living` (
    `id` TINYINT NOT NULL PRIMARY KEY,
    `day` INT NOT NULL,
    `state` MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what the powers did, a line at a time. Lines with `big` set are kept for good; the rest for a season
'CREATE TABLE IF NOT EXISTS `v4_living_log` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `day` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `power` VARCHAR(8) NOT NULL DEFAULT \'\',
    `other` VARCHAR(8) NOT NULL DEFAULT \'\',
    `city` INT NOT NULL DEFAULT 0,
    `big` TINYINT NOT NULL DEFAULT 0,
    `text` VARCHAR(255) NOT NULL,
    `why` VARCHAR(255) NOT NULL DEFAULT \'\',
    KEY `by_day` (`day`),
    KEY `by_power` (`power`, `id`),
    KEY `by_big` (`big`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// a player's standing with each power, in hundredths of a point; today is what they have done since midnight, recent the last few moves, marks what the city remembers of them
'CREATE TABLE IF NOT EXISTS `v4_standing` (
    `userid` INT NOT NULL PRIMARY KEY,
    `union_` SMALLINT NOT NULL DEFAULT 0,
    `old_` SMALLINT NOT NULL DEFAULT 0,
    `law_` SMALLINT NOT NULL DEFAULT 0,
    `money_` SMALLINT NOT NULL DEFAULT 0,
    `press_` SMALLINT NOT NULL DEFAULT 0,
    `street_` SMALLINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `last` INT UNSIGNED NOT NULL DEFAULT 0,
    `deeds` INT NOT NULL DEFAULT 0,
    `seeded` INT NOT NULL DEFAULT 0,
    `today` VARCHAR(800) NOT NULL DEFAULT \'\',
    `recent` TEXT NOT NULL,
    `marks` TEXT NOT NULL,
    KEY `active` (`last`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_living_day', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_living_day')",
// the landmarks the storylines have left behind, so a page need not read the state to draw the skyline: '2:bell,4:wheel'
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_living_marks', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_living_marks')",
// a copy of the state as it was when the day was settled. Every page loads the settings anyway, so reading the city costs nothing
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_living_state', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_living_state')",
// 'off' stops the powers and the market from touching any player's prices, pay or chances; the city itself goes on
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_living', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_living')"];
