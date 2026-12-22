<?php
// Great works: what is built or being built in each city and who paid. And the book of masters, for after level 100
return ["CREATE TABLE IF NOT EXISTS `v4_works` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `site` VARCHAR(8) NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `name` VARCHAR(70) NOT NULL,
    `founder` INT NOT NULL,
    `builder` VARCHAR(8) NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'raising',
    `stage` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `raised` BIGINT NOT NULL DEFAULT 0,
    `total` BIGINT NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `trouble` VARCHAR(8) NOT NULL DEFAULT '',
    `delay` INT UNSIGNED NOT NULL DEFAULT 0,
    `kept` INT UNSIGNED NOT NULL DEFAULT 0,
    `shut` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `diary` TEXT NOT NULL,
    `founded` INT UNSIGNED NOT NULL,
    `opened` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `one_a_site` (`city`, `site`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// stage 0 is upkeep
"CREATE TABLE IF NOT EXISTS `v4_work_gifts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `work` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `stage` TINYINT UNSIGNED NOT NULL,
    `amount` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `gone` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `by_work` (`work`, `gone`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_work_givers` (
    `work` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `total` BIGINT NOT NULL,
    PRIMARY KEY (`work`, `userid`),
    KEY `by_player` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what stands where, so the skyline and the bonuses cost no query; and when next something is due
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_works', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_works')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_works_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_works_due')",
// `begun` is what the player's counters came to on the day they opened the book
"CREATE TABLE IF NOT EXISTS `v4_masters` (
    `userid` INT NOT NULL PRIMARY KEY,
    `opened` INT UNSIGNED NOT NULL,
    `begun` TEXT NOT NULL,
    `ranks` VARCHAR(120) NOT NULL DEFAULT '',
    `title` VARCHAR(16) NOT NULL DEFAULT '',
    `crime` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
