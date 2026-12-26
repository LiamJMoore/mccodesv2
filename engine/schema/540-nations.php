<?php
// Cities that behave like countries (engine/mods/Nation.php): how every two of them get on, each reason for it, what has been said about it, how each city is doing, and when each part of it wants to be looked at again
return [
'CREATE TABLE IF NOT EXISTS `v4_nation_ties` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `base` SMALLINT NOT NULL DEFAULT 0,
    `live` VARCHAR(8000) NOT NULL DEFAULT \'[]\',
    `score` SMALLINT NOT NULL DEFAULT 0,
    `was` SMALLINT NOT NULL DEFAULT 0,
    `mood` VARCHAR(8) NOT NULL DEFAULT \'even\',
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`a`, `b`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_marks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `points` SMALLINT NOT NULL,
    `line` VARCHAR(200) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `staff` INT NOT NULL DEFAULT 0,
    KEY `pair` (`a`, `b`, `until`),
    KEY `until` (`until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `a` INT NOT NULL DEFAULT 0,
    `b` INT NOT NULL DEFAULT 0,
    `line` VARCHAR(255) NOT NULL,
    `weight` TINYINT NOT NULL DEFAULT 1,
    `money` BIGINT NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    KEY `at` (`at`),
    KEY `a` (`a`, `id`),
    KEY `b` (`b`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_city` (
    `city` INT NOT NULL PRIMARY KEY,
    `anger` SMALLINT NOT NULL DEFAULT 100,
    `out_since` INT UNSIGNED NOT NULL DEFAULT 0,
    `out_until` INT UNSIGNED NOT NULL DEFAULT 0,
    `spent` BIGINT NOT NULL DEFAULT 0,
    `spent_day` INT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_clock` (
    `part` VARCHAR(12) NOT NULL PRIMARY KEY,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `last` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
