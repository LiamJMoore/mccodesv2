<?php
// The hunter's trade: each hunter's standing, their contracts, and the people they have dealt with.
return [
    // `works` is what has been bought for the office; `used` the marks of words dealt lately, so that the next case keeps off them; `took` numbers the folders, so each is there once
    "CREATE TABLE IF NOT EXISTS `v4_hunters` (
        `userid` INT NOT NULL PRIMARY KEY,
        `standing` INT UNSIGNED NOT NULL DEFAULT 0,
        `licence` INT UNSIGNED NOT NULL DEFAULT 0,
        `partner` VARCHAR(8) NOT NULL DEFAULT 'otti',
        `works` VARCHAR(80) NOT NULL DEFAULT '',
        `tips` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `today` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `took` INT UNSIGNED NOT NULL DEFAULT 0,
        `long_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `long_next` INT UNSIGNED NOT NULL DEFAULT 0,
        `brought` INT UNSIGNED NOT NULL DEFAULT 0,
        `let_go` INT UNSIGNED NOT NULL DEFAULT 0,
        `hid` INT UNSIGNED NOT NULL DEFAULT 0,
        `lost` INT UNSIGNED NOT NULL DEFAULT 0,
        `legends` INT UNSIGNED NOT NULL DEFAULT 0,
        `used` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `data` is the whole case, answer included, and never changes; `play` is what the hunter has done with it; `board` how they have pinned it up
    "CREATE TABLE IF NOT EXISTS `v4_hunts` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(8) NOT NULL,
        `state` VARCHAR(8) NOT NULL DEFAULT 'on',
        `level` INT NOT NULL,
        `pay` INT UNSIGNED NOT NULL,
        `person` INT UNSIGNED NOT NULL DEFAULT 0,
        `opened` INT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        `closed` INT UNSIGNED NOT NULL DEFAULT 0,
        `data` MEDIUMTEXT NOT NULL,
        `play` TEXT NOT NULL,
        `board` TEXT NOT NULL,
        KEY `by_player` (`userid`, `state`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `state`: cells, paid, hidden or away while something is still to come of it at `due`; back when they can be hunted again; over when it is finished
    "CREATE TABLE IF NOT EXISTS `v4_hunt_people` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `name` VARCHAR(60) NOT NULL,
        `state` VARCHAR(8) NOT NULL,
        `times` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `sum` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        `due` INT UNSIGNED NOT NULL DEFAULT 0,
        `who` TEXT NOT NULL,
        `story` VARCHAR(400) NOT NULL DEFAULT '',
        KEY `by_player` (`userid`, `state`, `at`),
        KEY `waiting` (`due`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_hunt_key', '" . bin2hex(random_bytes(24)) . "' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hunt_key')",
    "INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_hunt_due', '4000000000' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hunt_due')",
];
