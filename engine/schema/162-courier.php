<?php
// LMCodes: the daily paper: every edition as it was printed, and who has opened the safe in it (engine/mods/Courier.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_courier` (
    `day` DATE NOT NULL PRIMARY KEY,
    `no` INT UNSIGNED NOT NULL,
    `name` VARCHAR(60) NOT NULL,
    `head` VARCHAR(255) NOT NULL,
    `data` MEDIUMTEXT NOT NULL,
    `art` MEDIUMTEXT NOT NULL,
    `staff` TEXT NOT NULL,
    `made` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_courier_safe` (
    `day` DATE NOT NULL,
    `userid` INT NOT NULL,
    `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `said` VARCHAR(60) NOT NULL DEFAULT '',
    `opened` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `userid`),
    KEY `first` (`day`, `opened`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'paper_name', 'The Evening Courier', 'string' FROM (SELECT 1 AS `x`) AS `d` WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'paper_name')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_courier_day', '', 'string' FROM (SELECT 1 AS `x`) AS `d` WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_courier_day')",
];
