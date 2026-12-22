<?php
return [
    // one row a player: the lock their games are played under, and the loss limit in force today
    "CREATE TABLE IF NOT EXISTS `v4_backroom_players` (
    `userid` INT NOT NULL PRIMARY KEY,
    `day` DATE NOT NULL,
    `day_limit` INT UNSIGNED NOT NULL DEFAULT 0,
    `own_limit` INT UNSIGNED NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_backroom_days` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `game` VARCHAR(4) NOT NULL,
    `plays` INT UNSIGNED NOT NULL DEFAULT 0,
    `staked` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `returned` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`, `game`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_backroom_games` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `game` VARCHAR(4) NOT NULL,
    `day` DATE NOT NULL,
    `stake` INT UNSIGNED NOT NULL,
    `doubled_on` DATE NULL DEFAULT NULL,
    `deck` VARCHAR(120) NOT NULL,
    `drawn` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `mine` VARCHAR(64) NOT NULL,
    `theirs` VARCHAR(64) NOT NULL DEFAULT '',
    `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `open` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `paid` INT UNSIGNED NOT NULL DEFAULT 0,
    `result` VARCHAR(12) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL,
    KEY `player` (`userid`, `game`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_backroom_duels` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `a` INT NOT NULL,
    `b` INT NOT NULL DEFAULT 0,
    `asked` INT NOT NULL DEFAULT 0,
    `stake` INT UNSIGNED NOT NULL,
    `a_day` DATE NOT NULL,
    `b_day` DATE NULL DEFAULT NULL,
    `a_dice` CHAR(5) NOT NULL DEFAULT '',
    `b_dice` CHAR(5) NOT NULL DEFAULT '',
    `claims` VARCHAR(200) NOT NULL DEFAULT '',
    `turn` INT NOT NULL DEFAULT 0,
    `step` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` VARCHAR(8) NOT NULL DEFAULT 'offer',
    `winner` INT NOT NULL DEFAULT 0,
    `ended` VARCHAR(8) NOT NULL DEFAULT '',
    `until` INT UNSIGNED NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    KEY `due` (`status`, `until`),
    KEY `player_a` (`a`, `status`),
    KEY `player_b` (`b`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
