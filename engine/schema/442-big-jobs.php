<?php
// Robberies residents' gangs mean to do on residents' companies and on one another (engine/mods/BigMoneyJobs.php), and which side a player took
return [
'CREATE TABLE IF NOT EXISTS `v4_big_jobs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `kind` VARCHAR(5) NOT NULL,
    `city` INT NOT NULL,
    `gang` INT NOT NULL,
    `gang_name` VARCHAR(80) NOT NULL,
    `target` INT UNSIGNED NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `leader` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `state` ENUM(\'plan\',\'won\',\'lost\',\'off\') NOT NULL DEFAULT \'plan\',
    `took` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `due` (`state`, `due`),
    KEY `in_city` (`city`, `at`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_big_sides` (
    `userid` INT UNSIGNED NOT NULL,
    `day` DATE NOT NULL,
    `job` INT UNSIGNED NOT NULL,
    `side` ENUM(\'crew\',\'law\') NOT NULL,
    `state` ENUM(\'in\',\'owed\',\'paid\',\'lost\',\'late\') NOT NULL DEFAULT \'in\',
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`),
    UNIQUE KEY `once` (`job`, `userid`),
    KEY `owed` (`state`, `next`),
    KEY `day` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
