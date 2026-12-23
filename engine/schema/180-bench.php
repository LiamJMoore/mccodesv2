<?php
// The Hard Bench: what the city gives to a hall by the docks, who gave it, and who had a hand in the plate (engine/mods/Bench.php).
// Tins are kept in hundredths, and a share of somebody's money in hundredths of a percent.
return [
"CREATE TABLE IF NOT EXISTS `v4_bench_weeks` (
    `week` CHAR(8) NOT NULL PRIMARY KEY,
    `target` INT UNSIGNED NOT NULL,
    `tins` INT UNSIGNED NOT NULL DEFAULT 0,
    `marks` TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `sum` and `share` are everything somebody gave; `open_` is the part given under their own name, and nothing else is ever shown to anybody.
// `day` is the day that `day_sum`, `things` and `fed` belong to. `helped` is when a gift last took heat off, `stole` when they last took from the plate.
"CREATE TABLE IF NOT EXISTS `v4_bench_givers` (
    `userid` INT NOT NULL PRIMARY KEY,
    `sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `share` INT UNSIGNED NOT NULL DEFAULT 0,
    `open_sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `open_share` INT UNSIGNED NOT NULL DEFAULT 0,
    `quiet` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `hidden` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `day` DATE NOT NULL DEFAULT '2000-01-01',
    `day_sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `things` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `fed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `thanked` DATE NOT NULL DEFAULT '2000-01-01',
    `helped` INT UNSIGNED NOT NULL DEFAULT 0,
    `stole` INT UNSIGNED NOT NULL DEFAULT 0,
    `barred` INT UNSIGNED NOT NULL DEFAULT 0,
    `owes` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `most` (`open_sum`),
    KEY `share` (`open_share`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_bench_given` (
    `week` CHAR(8) NOT NULL,
    `userid` INT NOT NULL,
    `tins` INT UNSIGNED NOT NULL DEFAULT 0,
    `open_sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `open_share` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `userid`),
    KEY `most` (`week`, `open_sum`),
    KEY `share` (`week`, `open_share`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the plate goes round once a day, so it can be stolen from once a day
"CREATE TABLE IF NOT EXISTS `v4_bench_plate` (
    `day` DATE NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL,
    `caught` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
