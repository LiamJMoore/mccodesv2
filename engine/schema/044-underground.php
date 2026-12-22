<?php
// The Underground and the museum. v4_under holds one row per player: the trip they are on, or the last one. `ways` is
// what lies behind each way on, and never leaves the server until the player has chosen.
return ["CREATE TABLE IF NOT EXISTS `v4_under` (
    `userid` INT NOT NULL PRIMARY KEY,
    `day` DATE NOT NULL,
    `trips` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `live` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `level` INT NOT NULL DEFAULT 1,
    `trouble` VARCHAR(12) NOT NULL DEFAULT '',
    `step` INT UNSIGNED NOT NULL DEFAULT 0,
    `depth` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `oil` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `knocks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `heard` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `kit` VARCHAR(80) NOT NULL DEFAULT '',
    `ways` TEXT NOT NULL,
    `bag` TEXT NOT NULL,
    `trail` TEXT NOT NULL,
    `best` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `out` INT UNSIGNED NOT NULL DEFAULT 0,
    `lost` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_relics` (
    `userid` INT NOT NULL,
    `relic` VARCHAR(12) NOT NULL,
    `qty` INT UNSIGNED NOT NULL DEFAULT 0,
    `shown` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `relic`),
    KEY `holders` (`relic`, `shown`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_museum_sets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `setkey` VARCHAR(12) NOT NULL,
    `userid` INT NOT NULL,
    `gilt` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    UNIQUE KEY `once` (`setkey`, `userid`),
    KEY `theirs` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1", "CREATE TABLE IF NOT EXISTS `v4_museum_offers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `sender` INT NOT NULL,
    `receiver` INT NOT NULL,
    `give` VARCHAR(12) NOT NULL,
    `want` VARCHAR(12) NOT NULL DEFAULT '',
    `price` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(9) NOT NULL DEFAULT 'open',
    `at` INT UNSIGNED NOT NULL,
    KEY `inbox` (`receiver`, `state`, `at`),
    KEY `outbox` (`sender`, `state`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
