<?php
// The Lock-up: a player's bays and rating, the cars in them, the parked cars they have tried, races run and challenges.
return [
    "CREATE TABLE IF NOT EXISTS `v4_motor_garage` (
        `userid` INT NOT NULL PRIMARY KEY,
        `bays` TINYINT UNSIGNED NOT NULL DEFAULT 2,
        `parts` INT UNSIGNED NOT NULL DEFAULT 0,
        `rating` INT NOT NULL DEFAULT 1000,
        `races` INT UNSIGNED NOT NULL DEFAULT 0,
        `wins` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `best` (`races`, `rating`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_motor_cars` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `model` VARCHAR(16) NOT NULL,
        `paint` VARCHAR(12) NOT NULL,
        `trim` VARCHAR(8) NOT NULL DEFAULT 'plain',
        `cond` TINYINT UNSIGNED NOT NULL,
        `ceiling` TINYINT UNSIGNED NOT NULL DEFAULT 100,
        `engine` VARCHAR(8) NOT NULL DEFAULT 'stock',
        `tyres` VARCHAR(8) NOT NULL DEFAULT 'stock',
        `brakes` VARCHAR(8) NOT NULL DEFAULT 'stock',
        `frame` VARCHAR(8) NOT NULL DEFAULT 'stock',
        `hot_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `duel` INT UNSIGNED NOT NULL DEFAULT 0,
        `taken` INT UNSIGNED NOT NULL,
        KEY `owner` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_motor_jobs` (
        `userid` INT NOT NULL,
        `slot` CHAR(16) NOT NULL,
        `city` INT NOT NULL,
        `spot` TINYINT UNSIGNED NOT NULL,
        `day` DATE NOT NULL,
        `won` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `slot`, `city`, `spot`),
        KEY `a_day` (`userid`, `day`),
        KEY `old` (`day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_motor_races` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `course` TINYINT UNSIGNED NOT NULL,
        `week` CHAR(8) NOT NULL,
        `place` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `points` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `run` TEXT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once` (`userid`, `day`, `course`),
        KEY `board` (`week`, `userid`, `points`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_motor_duels` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `from_user` INT NOT NULL,
        `to_user` INT NOT NULL,
        `day` DATE NOT NULL,
        `course` TINYINT UNSIGNED NOT NULL,
        `stake` INT UNSIGNED NOT NULL,
        `car` INT UNSIGNED NOT NULL,
        `plan` VARCHAR(8) NOT NULL,
        `status` ENUM('open','done','refused','expired','cancelled') NOT NULL DEFAULT 'open',
        `winner` INT NOT NULL DEFAULT 0,
        `run` TEXT NULL,
        `expires` INT UNSIGNED NOT NULL,
        `closed` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `to_me` (`to_user`, `status`),
        KEY `from_me` (`from_user`, `status`),
        KEY `due` (`status`, `expires`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_motor_weeks` (
        `week` CHAR(8) NOT NULL,
        `place` TINYINT UNSIGNED NOT NULL,
        `userid` INT NOT NULL DEFAULT 0,
        `points` INT UNSIGNED NOT NULL DEFAULT 0,
        `money` INT UNSIGNED NOT NULL DEFAULT 0,
        `crystals` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`week`, `place`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
