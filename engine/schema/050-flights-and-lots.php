<?php
// Flights, special lots, what traders have sold lately, and the log of runs. Journeys, vehicles, shelves and cargo from
// engine v3 are kept as they are: the new columns say nothing for a journey already under way.
return [
    "ALTER TABLE `v3_travel` ADD COLUMN IF NOT EXISTS `way` VARCHAR(10) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS `origin` INT NOT NULL DEFAULT -1, ADD COLUMN IF NOT EXISTS `fare` INT NOT NULL DEFAULT 0,
        ADD COLUMN IF NOT EXISTS `miles` INT NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS `event` VARCHAR(10) NOT NULL DEFAULT '', ADD COLUMN IF NOT EXISTS `choice` VARCHAR(10) NOT NULL DEFAULT '',
        ADD COLUMN IF NOT EXISTS `chance` TINYINT UNSIGNED NOT NULL DEFAULT 0, ADD COLUMN IF NOT EXISTS `note` VARCHAR(160) NOT NULL DEFAULT ''",
    // a hidden compartment, which goes with the vehicle
    'ALTER TABLE `v3_vehicles` ADD COLUMN IF NOT EXISTS `fitted` TINYINT UNSIGNED NOT NULL DEFAULT 0',
    // the last landing of each player: where a sale counts towards the run that brought the goods
    "CREATE TABLE IF NOT EXISTS `v4_travellers` (
        `userid` INT NOT NULL PRIMARY KEY,
        `trips` INT UNSIGNED NOT NULL DEFAULT 0,
        `origin` INT NOT NULL DEFAULT -1,
        `city` INT NOT NULL DEFAULT 0,
        `way` VARCHAR(10) NOT NULL DEFAULT '',
        `fare` INT NOT NULL DEFAULT 0,
        `miles` INT NOT NULL DEFAULT 0,
        `landed` INT UNSIGNED NOT NULL DEFAULT 0,
        `news` VARCHAR(255) NOT NULL DEFAULT '',
        `bad` TINYINT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how glutted a city is with a good: crates sold there lately, wearing off with time
    "CREATE TABLE IF NOT EXISTS `v4_trade_glut` (
        `city` INT NOT NULL,
        `good` VARCHAR(20) NOT NULL,
        `crates` DOUBLE NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`city`, `good`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a special lot once somebody has bought from it, and how much of it each player has had
    "CREATE TABLE IF NOT EXISTS `v4_trade_lots` (
        `city` INT NOT NULL,
        `slot` INT UNSIGNED NOT NULL,
        `stock` INT NOT NULL,
        PRIMARY KEY (`city`, `slot`),
        KEY `old` (`slot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_trade_lot_buys` (
        `city` INT NOT NULL,
        `slot` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `qty` INT NOT NULL DEFAULT 0,
        PRIMARY KEY (`city`, `slot`, `userid`),
        KEY `old` (`slot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a run: everything sold after one landing
    "CREATE TABLE IF NOT EXISTS `v4_runs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `trip` INT UNSIGNED NOT NULL,
        `origin` INT NOT NULL,
        `city` INT NOT NULL,
        `way` VARCHAR(10) NOT NULL DEFAULT '',
        `miles` INT NOT NULL DEFAULT 0,
        `crates` INT UNSIGNED NOT NULL DEFAULT 0,
        `fare` INT NOT NULL DEFAULT 0,
        `paid` BIGINT NOT NULL DEFAULT 0,
        `got` BIGINT NOT NULL DEFAULT 0,
        `profit` BIGINT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        `week` CHAR(8) NOT NULL,
        UNIQUE KEY `one_run` (`userid`, `trip`),
        KEY `board` (`week`, `profit`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
