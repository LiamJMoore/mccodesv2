<?php
// Families: the name and crest, the characters who have retired, the traits they left, and the letters they write
return ["CREATE TABLE IF NOT EXISTS `v4_families` (
    `userid` INT NOT NULL PRIMARY KEY,
    `name` VARCHAR(24) NOT NULL,
    `crest` VARCHAR(40) NOT NULL,
    `motto` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `founded` INT UNSIGNED NOT NULL,
    `generation` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `born` INT UNSIGNED NOT NULL,
    `start` VARCHAR(24) NOT NULL DEFAULT '',
    `trust` BIGINT NOT NULL DEFAULT 0,
    `trust_level` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `papers` TEXT NULL,
    `signed` INT UNSIGNED NOT NULL DEFAULT 0,
    `letter_next` INT UNSIGNED NOT NULL DEFAULT 0,
    `favour_week` CHAR(8) NOT NULL DEFAULT '',
    `favours` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `wish` VARCHAR(12) NOT NULL DEFAULT '',
    `wish_from` BIGINT NOT NULL DEFAULT 0,
    `wish_done` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one row for each character who has retired. `before` is everything staff need to undo it; `undone` is 0 unless they have
"CREATE TABLE IF NOT EXISTS `v4_family_elders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `generation` SMALLINT UNSIGNED NOT NULL,
    `name` VARCHAR(64) NOT NULL,
    `level` SMALLINT UNSIGNED NOT NULL,
    `born` INT UNSIGNED NOT NULL,
    `retired` INT UNSIGNED NOT NULL,
    `place` VARCHAR(12) NOT NULL,
    `trait` VARCHAR(12) NOT NULL,
    `spouse` VARCHAR(64) NOT NULL DEFAULT '',
    `words` VARCHAR(160) NOT NULL DEFAULT '',
    `gilt` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `facts` TEXT NOT NULL,
    `face` MEDIUMTEXT NOT NULL,
    `before` MEDIUMTEXT NOT NULL,
    `undone` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `one_each` (`userid`, `generation`, `undone`),
    KEY `latest` (`retired`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_family_traits` (
    `userid` INT NOT NULL,
    `trait` VARCHAR(12) NOT NULL,
    `generation` SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `trait`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// a letter comes once to each generation. `due` is when the answer to a reply arrives, and `settled` is set by whoever delivers it
"CREATE TABLE IF NOT EXISTS `v4_family_letters` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `generation` SMALLINT UNSIGNED NOT NULL,
    `letter` VARCHAR(16) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `seen` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `reply` CHAR(1) NOT NULL DEFAULT '',
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `settled` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `once` (`userid`, `generation`, `letter`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
