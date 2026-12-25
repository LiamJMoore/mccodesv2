<?php
// Those who have had enough of Old Man Harrow (engine/mods/HarrowPlots.php), and his own book: every dollar out of the vault, and everything he has done or had done to him (harrow_note())
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_plots` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(8) DEFAULT NULL,
    `began` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `first` TINYINT NOT NULL DEFAULT 0,
    `took` BIGINT NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_harrow_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `line` VARCHAR(255) NOT NULL,
    `money` BIGINT NOT NULL DEFAULT 0,
    `who` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `firm` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    KEY `kind` (`kind`, `id`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
