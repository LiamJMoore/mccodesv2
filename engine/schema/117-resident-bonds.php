<?php
// What residents remember of players, the small jobs they hand out, and the gangs they run
return [
'CREATE TABLE IF NOT EXISTS `v4_resident_bonds` (
    `resident` INT NOT NULL,
    `userid` INT NOT NULL,
    `standing` TINYINT NOT NULL DEFAULT 0,
    `note` VARCHAR(12) NOT NULL DEFAULT "",
    `beaten` INT UNSIGNED NOT NULL DEFAULT 0,
    `revenge` INT UNSIGNED NOT NULL DEFAULT 0,
    `hit` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`resident`, `userid`),
    KEY `lately` (`userid`, `hit`),
    KEY `theirs` (`userid`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// one job a day for each player: the key sees to it
'CREATE TABLE IF NOT EXISTS `v4_resident_jobs` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `resident` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `ref` INT NOT NULL,
    `qty` INT NOT NULL DEFAULT 1,
    `pay` INT UNSIGNED NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT "open",
    `taken` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `day`),
    KEY `resident` (`resident`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_resident_gangs` (
    `gang` INT NOT NULL PRIMARY KEY,
    `charter` VARCHAR(12) NOT NULL,
    `city` INT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    `week` CHAR(8) NOT NULL DEFAULT "",
    `turf` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `feud` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `charter` (`charter`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
