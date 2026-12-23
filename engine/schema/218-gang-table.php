<?php
// The table: what happens to a gang and what it decides, what comes of it later, and who has come to live in the house
return [
// one matter at a time for a gang (`live`). day: what a day's work of everybody about was worth when it came up. way '' until it is decided
"CREATE TABLE IF NOT EXISTS `v4_gang_table` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `matter` VARCHAR(12) NOT NULL,
    `seed` INT UNSIGNED NOT NULL,
    `day` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `opened` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `closed` INT UNSIGNED NOT NULL DEFAULT 0,
    `way` CHAR(1) NOT NULL DEFAULT '',
    `cost` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(8) NOT NULL DEFAULT '',
    UNIQUE KEY `one` (`gang`, `live`),
    KEY `past` (`gang`, `matter`, `opened`),
    KEY `due` (`live`, `until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_gang_says` (
    `matter` INT UNSIGNED NOT NULL,
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `way` CHAR(1) NOT NULL,
    `why` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`matter`, `userid`),
    KEY `gang` (`gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what is on its way: 'word' is what came of a decision, 'next' the next chapter. share: how much of what was asked for was really paid, in percent
"CREATE TABLE IF NOT EXISTS `v4_gang_later` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(4) NOT NULL,
    `matter` VARCHAR(12) NOT NULL,
    `seed` INT UNSIGNED NOT NULL,
    `day` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `share` TINYINT UNSIGNED NOT NULL DEFAULT 100,
    `text` TEXT NULL,
    `fx` VARCHAR(120) NOT NULL DEFAULT '',
    KEY `due` (`at`),
    KEY `gang` (`gang`, `kind`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// state: here, one (one of the house for good), gone
"CREATE TABLE IF NOT EXISTS `v4_gang_folk` (
    `gang` INT NOT NULL,
    `who` VARCHAR(12) NOT NULL,
    `seed` INT UNSIGNED NOT NULL,
    `state` VARCHAR(4) NOT NULL DEFAULT 'here',
    `since` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`gang`, `who`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
