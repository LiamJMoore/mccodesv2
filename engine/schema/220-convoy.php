<?php
// The night roads: lorries and their drivers, runs, who is aboard, and who waits for them.
return [
    // a yard is a gang's (gang > 0, owner 0) or one player's (gang 0). `slot` keeps two browsers from opening the same yard twice
    "CREATE TABLE IF NOT EXISTS `v4_convoy_lorries` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `gang` INT NOT NULL DEFAULT 0,
        `owner` INT NOT NULL DEFAULT 0,
        `slot` TINYINT UNSIGNED NOT NULL,
        `sort` VARCHAR(8) NOT NULL DEFAULT 'van',
        `name` VARCHAR(40) NOT NULL,
        `sound` TINYINT UNSIGNED NOT NULL DEFAULT 100,
        `miles` INT UNSIGNED NOT NULL DEFAULT 0,
        `runs` INT UNSIGNED NOT NULL DEFAULT 0,
        `stopped` INT UNSIGNED NOT NULL DEFAULT 0,
        `out_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `run` INT UNSIGNED NOT NULL DEFAULT 0,
        `tale` TEXT NOT NULL,
        UNIQUE KEY `one_a_place` (`gang`, `owner`, `slot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_convoy_drivers` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `gang` INT NOT NULL DEFAULT 0,
        `owner` INT NOT NULL DEFAULT 0,
        `slot` TINYINT UNSIGNED NOT NULL,
        `name` VARCHAR(60) NOT NULL,
        `temper` VARCHAR(10) NOT NULL,
        `road` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `nerve` TINYINT UNSIGNED NOT NULL DEFAULT 2,
        `runs` INT UNSIGNED NOT NULL DEFAULT 0,
        `out_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `run` INT UNSIGNED NOT NULL DEFAULT 0,
        `tale` TEXT NOT NULL,
        `since` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one_a_place` (`gang`, `owner`, `slot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
