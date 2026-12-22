<?php
// Gang headquarters: a level, an emblem and rooms, the building work, the armoury and its loans, ranks, and what each member did this week
return [
'CREATE TABLE IF NOT EXISTS `v4_gang` (
    `gang` INT NOT NULL PRIMARY KEY,
    `xp` INT NOT NULL DEFAULT 0,
    `week` CHAR(8) NOT NULL DEFAULT \'\',
    `emblem` VARCHAR(40) NOT NULL DEFAULT \'\',
    `open` TINYINT NOT NULL DEFAULT 0,
    `pitch` VARCHAR(255) NOT NULL DEFAULT \'\',
    `rung` TINYINT NOT NULL DEFAULT 0,
    KEY `drawn` (`emblem`),
    KEY `hiring` (`open`),
    KEY `ladder` (`rung`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_rooms` (
    `gang` INT NOT NULL,
    `room` VARCHAR(12) NOT NULL,
    `level` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `room`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// the one thing the builders are on
'CREATE TABLE IF NOT EXISTS `v4_gang_works` (
    `gang` INT NOT NULL PRIMARY KEY,
    `room` VARCHAR(12) NOT NULL,
    `level` TINYINT NOT NULL,
    `cost` INT NOT NULL,
    `shifts` INT NOT NULL DEFAULT 0,
    `shifts_need` INT NOT NULL,
    `goods` INT NOT NULL DEFAULT 0,
    `goods_need` INT NOT NULL,
    `started` INT UNSIGNED NOT NULL,
    `starter` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_shifts` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `n` SMALLINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what the armoury owns, by who put it in. A loan moves nothing: it is a claim on one of these
'CREATE TABLE IF NOT EXISTS `v4_gang_stock` (
    `gang` INT NOT NULL,
    `item` INT NOT NULL,
    `giver` INT NOT NULL,
    `qty` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `item`, `giver`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_loans` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `item` INT NOT NULL,
    `userid` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `taken` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `back` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `out` (`gang`, `back`),
    KEY `held` (`userid`, `back`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_moves` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `other` INT NOT NULL DEFAULT 0,
    `item` INT NOT NULL,
    `qty` INT NOT NULL,
    `what` VARCHAR(8) NOT NULL,
    KEY `latest` (`gang`, `id`),
    KEY `doses` (`userid`, `what`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_ranks` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `name` VARCHAR(30) NOT NULL,
    `can` VARCHAR(120) NOT NULL DEFAULT \'\',
    `money` INT NOT NULL DEFAULT 0,
    `crystals` INT NOT NULL DEFAULT 0,
    KEY `of_gang` (`gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_posts` (
    `userid` INT NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `rank` INT NOT NULL,
    KEY `of_gang` (`gang`),
    KEY `of_rank` (`rank`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// what somebody with a daily limit has paid out of the vault
'CREATE TABLE IF NOT EXISTS `v4_gang_paid` (
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `money` BIGINT NOT NULL DEFAULT 0,
    `crystals` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `userid`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_deeds` (
    `gang` INT NOT NULL,
    `week` CHAR(8) NOT NULL,
    `userid` INT NOT NULL,
    `stat` VARCHAR(20) NOT NULL,
    `amount` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `week`, `userid`, `stat`),
    KEY `by_week` (`week`, `gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_gang_goals` (
    `gang` INT NOT NULL,
    `week` CHAR(8) NOT NULL,
    `stat` VARCHAR(20) NOT NULL,
    `target` INT NOT NULL,
    `money` INT NOT NULL,
    `paid` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'INSERT IGNORE INTO `v4_gang` (`gang`) SELECT `gangID` FROM `gangs`',
// a stake won back must never be cut off by a full vault
'ALTER TABLE `gangs` MODIFY `gangMONEY` BIGINT NOT NULL DEFAULT 0',
];
