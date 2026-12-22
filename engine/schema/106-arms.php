<?php
// Pieces: one row for each weapon or armour that has papers. `place` is where it is: bag, wall, or the slot of `users` it is worn in
return ["CREATE TABLE IF NOT EXISTS `v4_arms` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `item` INT NOT NULL,
    `owner` INT NOT NULL,
    `place` VARCHAR(16) NOT NULL DEFAULT 'bag',
    `spot` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `quality` TINYINT UNSIGNED NOT NULL,
    `maker` VARCHAR(12) NOT NULL,
    `cond` TINYINT UNSIGNED NOT NULL DEFAULT 100,
    `fitted` VARCHAR(80) NOT NULL DEFAULT '',
    `have` VARCHAR(255) NOT NULL DEFAULT '',
    `name` VARCHAR(160) NOT NULL DEFAULT '',
    `legend` VARCHAR(12) NULL,
    `wins` INT UNSIGNED NOT NULL DEFAULT 0,
    `past` VARCHAR(255) NOT NULL DEFAULT '',
    `born` INT UNSIGNED NOT NULL,
    UNIQUE KEY `one_of_each` (`legend`),
    KEY `by_owner` (`owner`, `place`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what has happened to it: who and whom are players, and their names are looked up when it is read
"CREATE TABLE IF NOT EXISTS `v4_arms_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `piece` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `what` VARCHAR(10) NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `whom` INT NOT NULL DEFAULT 0,
    `text` VARCHAR(200) NOT NULL DEFAULT '',
    KEY `by_piece` (`piece`, `id`),
    KEY `once_a_day` (`piece`, `whom`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// a player and their gunsmith
"CREATE TABLE IF NOT EXISTS `v4_arms_smith` (
    `userid` INT NOT NULL PRIMARY KEY,
    `regard` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `eye_day` DATE NULL,
    `clean_day` DATE NULL,
    `serviced` DATE NULL,
    `sat_day` DATE NULL,
    `found` VARCHAR(120) NOT NULL DEFAULT '',
    `wish` VARCHAR(12) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
