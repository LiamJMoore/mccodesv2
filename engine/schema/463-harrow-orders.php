<?php
// What Old Man Harrow has told the Dons (engine/mods/HarrowOrders.php), what a city's tax was before he raised it, and which policy it had before he changed it: players go by those. `slot` is held while an order waits for its answer, and empty after: two clicks make one
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_orders` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(24) DEFAULT NULL,
    `city` INT NOT NULL,
    `don` INT NOT NULL,
    `player` TINYINT NOT NULL DEFAULT 0,
    `kind` VARCHAR(10) NOT NULL,
    `arg` VARCHAR(20) NOT NULL DEFAULT \'\',
    `state` VARCHAR(8) NOT NULL DEFAULT \'sent\',
    `score` SMALLINT NOT NULL DEFAULT 0,
    `why` VARCHAR(1200) NOT NULL DEFAULT \'[]\',
    `said` VARCHAR(255) NOT NULL DEFAULT \'\',
    `after` VARCHAR(10) NOT NULL DEFAULT \'\',
    `at` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `slot` (`slot`),
    KEY `due` (`state`, `due`),
    KEY `city` (`city`, `at`),
    KEY `don` (`don`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_harrow_tax` (
    `city` INT NOT NULL,
    `week` CHAR(8) NOT NULL,
    `own` TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (`city`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_harrow_policy` (
    `city` INT NOT NULL,
    `week` CHAR(8) NOT NULL,
    `own` VARCHAR(12) NOT NULL,
    PRIMARY KEY (`city`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
