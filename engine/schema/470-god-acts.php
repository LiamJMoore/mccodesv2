<?php
// What The Hand has done to a life, and what came of it (engine/mods/God.php). `slot` is held while a story is on, and empty after: two clicks make one. A beat is one thing that happened in it, for the room and nobody else
return [
'CREATE TABLE IF NOT EXISTS `v4_god_acts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `power` VARCHAR(12) NOT NULL,
    `slot` VARCHAR(32) DEFAULT NULL,
    `who` INT NOT NULL,
    `other` INT NOT NULL DEFAULT 0,
    `arg` VARCHAR(20) NOT NULL DEFAULT \'\',
    `sum` BIGINT NOT NULL DEFAULT 0,
    `title` VARCHAR(160) NOT NULL DEFAULT \'\',
    `began` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `staff` INT NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL,
    `pic_was` TEXT NOT NULL,
    `pic_now` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `due` (`ended`, `next`),
    KEY `who` (`who`, `id`),
    KEY `other` (`other`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_god_beats` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `act` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `line` VARCHAR(255) NOT NULL,
    KEY `act` (`act`, `id`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
