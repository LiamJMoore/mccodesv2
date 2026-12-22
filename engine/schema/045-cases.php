<?php
// The Case File. v4_cases holds each day's puzzle, answer included; it is made from the date and a key of this game's
// own, so nobody can work tomorrow's out from the source code.
return ["CREATE TABLE IF NOT EXISTS `v4_cases` (
    `day` DATE NOT NULL PRIMARY KEY,
    `data` MEDIUMTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_case_files` (
    `day` DATE NOT NULL,
    `userid` INT NOT NULL,
    `clues` VARCHAR(40) NOT NULL DEFAULT '',
    `used` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `accused` TINYINT NOT NULL DEFAULT -1,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `userid`),
    KEY `board` (`day`, `status`, `used`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_case_streaks` (
    `userid` INT NOT NULL PRIMARY KEY,
    `last` DATE NOT NULL,
    `streak` INT UNSIGNED NOT NULL DEFAULT 0,
    `best` INT UNSIGNED NOT NULL DEFAULT 0,
    `closed` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_case_key', '" . bin2hex(random_bytes(24)) . "' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_case_key')"];
