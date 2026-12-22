<?php
// Gang wars with a score, a stake and an end. Wars already on when this arrives keep the terms they were declared on: no end, no stake
return [
'CREATE TABLE IF NOT EXISTS `v4_wars` (
    `id` INT NOT NULL PRIMARY KEY,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `a_name` VARCHAR(255) NOT NULL DEFAULT \'\',
    `b_name` VARCHAR(255) NOT NULL DEFAULT \'\',
    `started` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL DEFAULT 0,
    `stake` INT NOT NULL DEFAULT 0,
    `met` TINYINT NOT NULL DEFAULT 0,
    `a_score` INT NOT NULL DEFAULT 0,
    `b_score` INT NOT NULL DEFAULT 0,
    `state` ENUM(\'on\', \'a\', \'b\', \'draw\') NOT NULL DEFAULT \'on\',
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `of_a` (`a`, `ended`),
    KEY `of_b` (`b`, `ended`),
    KEY `due` (`state`, `ends`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_war_hits` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `war` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `side` CHAR(1) NOT NULL,
    `winner` INT NOT NULL,
    `loser` INT NOT NULL,
    `city` INT NOT NULL,
    `points` TINYINT NOT NULL,
    KEY `of_war` (`war`, `at`),
    KEY `pair` (`war`, `winner`, `loser`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'INSERT IGNORE INTO `v4_wars` (`id`, `a`, `b`, `a_name`, `b_name`, `started`)
    SELECT `w`.`warID`, `w`.`warDECLARER`, `w`.`warDECLARED`, `g1`.`gangNAME`, `g2`.`gangNAME`, `w`.`warTIME` FROM `gangwars` AS `w`
    INNER JOIN `gangs` AS `g1` ON `g1`.`gangID` = `w`.`warDECLARER` INNER JOIN `gangs` AS `g2` ON `g2`.`gangID` = `w`.`warDECLARED`',
];
