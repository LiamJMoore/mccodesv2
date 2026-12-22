<?php
return [
    // one table: what everybody may see is in `state`, the deck and the hands are in `secret` (engine/mods/Tables.php)
    "CREATE TABLE IF NOT EXISTS `v4_tables` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `room` VARCHAR(5) NOT NULL,
    `status` VARCHAR(6) NOT NULL DEFAULT 'open',
    `cup` VARCHAR(12) NOT NULL DEFAULT '',
    `step` INT UNSIGNED NOT NULL DEFAULT 1,
    `due` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `people` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `state` MEDIUMTEXT NOT NULL,
    `secret` TEXT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    KEY `due` (`status`, `due`),
    KEY `room` (`room`, `status`),
    KEY `cup` (`cup`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // where each player sits, and the day and the sum of what they paid for the chair
    "CREATE TABLE IF NOT EXISTS `v4_table_chairs` (
    `userid` INT NOT NULL,
    `spot` VARCHAR(5) NOT NULL,
    `table_id` INT UNSIGNED NOT NULL,
    `day` DATE NOT NULL,
    `paid` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `spot`),
    KEY `table_id` (`table_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_regulars` (
    `id` SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
    `purse` INT UNSIGNED NOT NULL,
    `tilt` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what is between a player and a regular: `net` is what the player is up on them
    "CREATE TABLE IF NOT EXISTS `v4_table_ties` (
    `userid` INT NOT NULL,
    `regular` SMALLINT UNSIGNED NOT NULL,
    `hands` INT UNSIGNED NOT NULL DEFAULT 0,
    `net` BIGINT NOT NULL DEFAULT 0,
    `mood` TINYINT NOT NULL DEFAULT 0,
    `shy_until` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `regular`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_people` (
    `userid` INT NOT NULL PRIMARY KEY,
    `rep` INT NOT NULL DEFAULT 0,
    `rep_day` DATE NULL DEFAULT NULL,
    `rep_today` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `hands` INT UNSIGNED NOT NULL DEFAULT 0,
    `entered` INT UNSIGNED NOT NULL DEFAULT 0,
    `faced` INT UNSIGNED NOT NULL DEFAULT 0,
    `gave` INT UNSIGNED NOT NULL DEFAULT 0,
    `pots` INT UNSIGNED NOT NULL DEFAULT 0,
    `biggest` INT UNSIGNED NOT NULL DEFAULT 0,
    `walked` INT UNSIGNED NOT NULL DEFAULT 0,
    `nights` INT UNSIGNED NOT NULL DEFAULT 0,
    `cups` INT UNSIGNED NOT NULL DEFAULT 0,
    `up_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `up_net` INT NOT NULL DEFAULT 0,
    `up_got` INT UNSIGNED NOT NULL DEFAULT 0,
    `up_why` VARCHAR(20) NOT NULL DEFAULT '',
    KEY `rep` (`rep`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // money that crossed the table from one player to another in a day; 0 is the regulars, all together
    "CREATE TABLE IF NOT EXISTS `v4_table_flow` (
    `day` DATE NOT NULL,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `amount` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `hands` INT UNSIGNED NOT NULL DEFAULT 0,
    `odd` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `a`, `b`),
    KEY `b` (`b`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_famous` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `room` VARCHAR(5) NOT NULL,
    `pot` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `data` TEXT NOT NULL,
    KEY `kind` (`kind`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // finished hands with two or more players in them, with every card, for staff only; kept a month
    "CREATE TABLE IF NOT EXISTS `v4_table_hands` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `table_id` INT UNSIGNED NOT NULL,
    `room` VARCHAR(5) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `pot` INT UNSIGNED NOT NULL,
    `data` TEXT NOT NULL,
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_hand_of` (
    `userid` INT NOT NULL,
    `hand` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `hand`),
    KEY `hand` (`hand`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_entries` (
    `cup` VARCHAR(12) NOT NULL,
    `userid` INT NOT NULL,
    `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `won` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `place` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `prize` INT UNSIGNED NOT NULL DEFAULT 0,
    `day` DATE NOT NULL,
    PRIMARY KEY (`cup`, `userid`),
    KEY `player` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_table_cups` (
    `cup` VARCHAR(12) NOT NULL PRIMARY KEY,
    `state` VARCHAR(6) NOT NULL DEFAULT 'heats',
    `starts` INT UNSIGNED NOT NULL,
    `round` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `alive` TEXT NOT NULL,
    `winner` VARCHAR(80) NOT NULL DEFAULT '',
    `winner_id` INT NOT NULL DEFAULT 0,
    `prize` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `due` (`state`, `starts`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // money lent to a regular who went broke
    "CREATE TABLE IF NOT EXISTS `v4_table_markers` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `regular` SMALLINT UNSIGNED NOT NULL,
    `amount` INT UNSIGNED NOT NULL,
    `state` VARCHAR(5) NOT NULL DEFAULT 'ask',
    `day` DATE NULL DEFAULT NULL,
    `due` INT UNSIGNED NOT NULL,
    `back` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `player` (`userid`, `state`),
    KEY `due` (`state`, `due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
