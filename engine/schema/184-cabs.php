<?php
// Cabs: a player's day in the back of one, the ride or the shift they are in the middle of, and what each driver thinks of them (engine/mods/Cabs.php, CabShift.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_cabs` (
    `userid` INT NOT NULL PRIMARY KEY,
    `day` DATE NOT NULL,
    `rides` TINYINT NOT NULL DEFAULT 0,
    `tips` TINYINT NOT NULL DEFAULT 0,
    `jobs` TINYINT NOT NULL DEFAULT 0,
    `gifts` TINYINT NOT NULL DEFAULT 0,
    `cools` TINYINT NOT NULL DEFAULT 0,
    `shifts` TINYINT NOT NULL DEFAULT 0,
    `seq` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `place` VARCHAR(10) NOT NULL DEFAULT '',
    `ride` TEXT NOT NULL,
    `shift` TEXT NOT NULL,
    `memo` TEXT NOT NULL,
    `drives` INT NOT NULL DEFAULT 0,
    `best` INT NOT NULL DEFAULT 0,
    `ways` INT NOT NULL DEFAULT 0,
    `rights` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_cab_known` (
    `userid` INT NOT NULL,
    `driver` VARCHAR(10) NOT NULL,
    `rides` INT NOT NULL DEFAULT 0,
    `liking` SMALLINT NOT NULL DEFAULT 0,
    `part` TINYINT NOT NULL DEFAULT 0,
    `part_day` VARCHAR(10) NOT NULL DEFAULT '',
    `picks` VARCHAR(12) NOT NULL DEFAULT '',
    `last` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `driver`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
