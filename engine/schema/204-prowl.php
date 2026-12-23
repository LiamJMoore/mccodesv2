<?php
// LMCodes: housebreaking (engine/mods/Prowl.php): a burglar's day and what the fence remembers of them, their notebook door by door, the nights, and what they carried off
return [
"CREATE TABLE IF NOT EXISTS `v4_prowl` (
    `userid` INT NOT NULL PRIMARY KEY,
    `day` DATE NOT NULL,
    `used` TINYINT NOT NULL DEFAULT 0,
    `last` INT NOT NULL DEFAULT 0,
    `jobs` INT NOT NULL DEFAULT 0,
    `clean` INT NOT NULL DEFAULT 0,
    `given` INT NOT NULL DEFAULT 0,
    `memo` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `stay` is which household the page is about: when they move away it is a clean page. `squares`: 28 bits, the parts of the week that were watched
"CREATE TABLE IF NOT EXISTS `v4_prowl_doors` (
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `door` TINYINT NOT NULL,
    `stay` INT NOT NULL,
    `squares` INT UNSIGNED NOT NULL DEFAULT 0,
    `facts` INT UNSIGNED NOT NULL DEFAULT 0,
    `visits` TINYINT NOT NULL DEFAULT 0,
    `last` INT NOT NULL DEFAULT 0,
    `face` TINYINT NOT NULL DEFAULT 0,
    `soft` TINYINT NOT NULL DEFAULT 0,
    `taken` TEXT NOT NULL,
    PRIMARY KEY (`userid`, `city`, `door`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_prowl_jobs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `door` TINYINT NOT NULL,
    `stay` INT NOT NULL,
    `at` INT NOT NULL,
    `ended` INT NOT NULL DEFAULT 0,
    `state` VARCHAR(6) NOT NULL DEFAULT 'on',
    `named` VARCHAR(12) NOT NULL DEFAULT '',
    `scene` MEDIUMTEXT NOT NULL,
    KEY `who` (`userid`, `state`),
    KEY `street` (`city`, `ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `worth` in dollars, fixed on the night. `state`: held, sold, back (given back), asked (for money), paid, kept
"CREATE TABLE IF NOT EXISTS `v4_prowl_things` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `job` INT UNSIGNED NOT NULL,
    `thing` VARCHAR(12) NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `city` INT NOT NULL,
    `door` TINYINT NOT NULL,
    `stay` INT NOT NULL,
    `worth` INT NOT NULL DEFAULT 0,
    `hot` INT NOT NULL DEFAULT 0,
    `state` VARCHAR(6) NOT NULL DEFAULT 'held',
    `at` INT NOT NULL,
    `paid` INT NOT NULL DEFAULT 0,
    KEY `who` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
