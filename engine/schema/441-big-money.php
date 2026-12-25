<?php
// Who pays whom among the residents' gangs, companies and the Hall (engine/mods/BigMoney.php): the standing arrangements, and one line for each thing that moved
return [
'CREATE TABLE IF NOT EXISTS `v4_big_covers` (
    `firm` INT UNSIGNED NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `city` INT NOT NULL,
    `rate` TINYINT UNSIGNED NOT NULL,
    `fear` TINYINT UNSIGNED NOT NULL DEFAULT 30,
    `missed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `paid` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    KEY `due` (`next`),
    KEY `of_gang` (`gang`),
    KEY `in_city` (`city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_big_flows` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `a` VARCHAR(5) NOT NULL,
    `a_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `a_name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `b` VARCHAR(5) NOT NULL,
    `b_id` INT UNSIGNED NOT NULL DEFAULT 0,
    `b_name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `money` INT UNSIGNED NOT NULL DEFAULT 0,
    `fear` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `text` VARCHAR(220) NOT NULL DEFAULT \'\',
    KEY `in_city` (`city`, `at`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_big_grudges` (
    `gang` INT NOT NULL PRIMARY KEY,
    `against` INT NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    KEY `due` (`due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
