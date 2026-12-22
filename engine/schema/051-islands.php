<?php
// Private islands: the deed and what stands on it, the warehouse, and who may call.
return [
    "CREATE TABLE IF NOT EXISTS `v4_islands` (
        `userid` INT NOT NULL PRIMARY KEY,
        `seed` INT UNSIGNED NOT NULL,
        `name` VARCHAR(30) NOT NULL,
        `bought` INT UNSIGNED NOT NULL,
        `finished` INT UNSIGNED NOT NULL DEFAULT 0,
        `spent` BIGINT NOT NULL DEFAULT 0,
        `vault` BIGINT NOT NULL DEFAULT 0,
        `there` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid_until` INT UNSIGNED NOT NULL,
        `rested` DATE NULL,
        `jetty` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `airstrip` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `ground` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `house` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `safe` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `store` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `guards` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `garden` TINYINT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_island_store` (
        `userid` INT NOT NULL,
        `good` VARCHAR(20) NOT NULL,
        `qty` INT NOT NULL DEFAULT 0,
        `paid` BIGINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `good`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_island_guests` (
        `owner` INT NOT NULL,
        `guest` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`owner`, `guest`),
        KEY `invited_to` (`guest`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
