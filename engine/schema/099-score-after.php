<?php
// LMCodes: the big scores, afterwards: what the specialists remember, what is under the bed or on the wall, the crew sheet, and what is still to come of it.
return [
    "CREATE TABLE IF NOT EXISTS `v4_score_people` (
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `regard` TINYINT NOT NULL DEFAULT 0,
        `jobs` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `cells` INT UNSIGNED NOT NULL DEFAULT 0,
        `last` VARCHAR(8) NOT NULL DEFAULT '',
        PRIMARY KEY (`userid`, `who`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `once` is 'crown:meridew' for a trophy, so a player has each one time; 'score:loot:bag' for anything else
    "CREATE TABLE IF NOT EXISTS `v4_score_loot` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `once` VARCHAR(32) NOT NULL,
        `job` VARCHAR(12) NOT NULL,
        `name` VARCHAR(90) NOT NULL,
        `sort` VARCHAR(8) NOT NULL,
        `worth` INT UNSIGNED NOT NULL DEFAULT 0,
        `got` INT UNSIGNED NOT NULL,
        `place` VARCHAR(5) NOT NULL DEFAULT 'bag',
        UNIQUE KEY `once` (`userid`, `once`),
        KEY `where_it_is` (`userid`, `place`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_score_sheet` (
        `userid` INT NOT NULL,
        `job` VARCHAR(12) NOT NULL,
        `rule` VARCHAR(8) NOT NULL DEFAULT '',
        `grade` TINYINT UNSIGNED NOT NULL,
        `times` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        `best` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `job`, `rule`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_score_first` (
        `job` VARCHAR(12) NOT NULL PRIMARY KEY,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_score_later` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `who` VARCHAR(10) NOT NULL DEFAULT '',
        `money` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `due` (`at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
