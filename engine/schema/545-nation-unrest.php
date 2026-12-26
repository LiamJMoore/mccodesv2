<?php
// Unrest (engine/mods/NationUnrest.php): what is on in a city or was (a protest, a strike, a plot against its Don, a vote to leave and the time outside), what each city has against its Don and remembers, and who has had their say
return [
'CREATE TABLE IF NOT EXISTS `v4_nation_unrest` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(16) NULL,
    `city` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `phase` VARCHAR(8) NOT NULL,
    `about` VARCHAR(8) NOT NULL DEFAULT \'\',
    `who` INT NOT NULL DEFAULT 0,
    `name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `don` INT NOT NULL DEFAULT 0,
    `size` INT NOT NULL DEFAULT 0,
    `grp` INT UNSIGNED NOT NULL DEFAULT 0,
    `signs` INT NOT NULL DEFAULT 0,
    `calm` INT NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(8) NOT NULL DEFAULT \'\',
    `line` VARCHAR(255) NOT NULL DEFAULT \'\',
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `ended` (`ended`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_grudge` (
    `city` INT NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `why` TEXT NOT NULL,
    `st` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_voices` (
    `event` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `says` VARCHAR(4) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`event`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
