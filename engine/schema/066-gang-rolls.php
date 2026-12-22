<?php
// Rolls (wins by the whole gang, one after another) and the ladder gangs climb week by week
return [
// quarters: a full win is four, one that hardly counts is one
'CREATE TABLE IF NOT EXISTS `v4_rolls` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `started` INT UNSIGNED NOT NULL,
    `last` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `quarters` INT NOT NULL DEFAULT 0,
    `respect` INT NOT NULL DEFAULT 0,
    `paid` INT NOT NULL DEFAULT 0,
    KEY `latest` (`gang`, `id`),
    KEY `best` (`gang`, `quarters`),
    KEY `record` (`quarters`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_roll_hits` (
    `roll` INT NOT NULL,
    `victim` INT NOT NULL,
    `winner` INT NOT NULL,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `worth` TINYINT NOT NULL,
    PRIMARY KEY (`roll`, `victim`),
    KEY `took_part` (`roll`, `winner`),
    KEY `again` (`gang`, `victim`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// who used to be in which gang: beating an old friend is worth little
'CREATE TABLE IF NOT EXISTS `v4_gang_left` (
    `userid` INT NOT NULL,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// rival 0: the odd gang out, up against its own last week
'CREATE TABLE IF NOT EXISTS `v4_ladder` (
    `week` CHAR(8) NOT NULL,
    `gang` INT NOT NULL,
    `rival` INT NOT NULL DEFAULT 0,
    `rung` TINYINT NOT NULL,
    `score` INT NOT NULL DEFAULT 0,
    `against` INT NOT NULL DEFAULT 0,
    `result` VARCHAR(8) NOT NULL DEFAULT \'\',
    `money` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `gang`),
    KEY `of_gang` (`gang`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT \'engine_ladder_week\', \'\', \'string\' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = \'engine_ladder_week\')',
];
