<?php
// What an administrator has set going among the residents (engine/mods/Strings.php). `slot` is held by one at a time and empty once it is over: two clicks make one
return [
'CREATE TABLE IF NOT EXISTS `v4_strings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `kind` VARCHAR(12) NOT NULL,
    `slot` VARCHAR(20) DEFAULT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `a` INT NOT NULL DEFAULT 0,
    `b` INT NOT NULL DEFAULT 0,
    `strength` TINYINT NOT NULL DEFAULT 0,
    `phase` VARCHAR(10) NOT NULL DEFAULT \'\',
    `title` VARCHAR(160) NOT NULL DEFAULT \'\',
    `began` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `staff` INT NOT NULL DEFAULT 0,
    `log_from` INT UNSIGNED NOT NULL DEFAULT 0,
    `st` MEDIUMTEXT NOT NULL,
    `pic_was` MEDIUMTEXT NOT NULL,
    `pic_now` MEDIUMTEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `due` (`ended`, `next`),
    KEY `kind` (`kind`, `ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
