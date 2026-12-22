<?php
// The street map: who holds each block of each city and what they run there, and what one lot does to take it from another
return [
    // `id` is the city times a hundred plus the block's place on the map. good, eyes and till are in hundredths
    "CREATE TABLE IF NOT EXISTS `v4_blocks` (
        `id` INT UNSIGNED NOT NULL PRIMARY KEY,
        `city` INT NOT NULL,
        `userid` INT NOT NULL DEFAULT 0,
        `since` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        `racket` VARCHAR(12) NOT NULL DEFAULT '',
        `rate` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `good` SMALLINT UNSIGNED NOT NULL DEFAULT 4500,
        `eyes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `till` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `filled` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `orders` VARCHAR(6) NOT NULL DEFAULT 'men',
        `beat_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `shut_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `stock_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `walked` INT UNSIGNED NOT NULL DEFAULT 0,
        `treated` INT UNSIGNED NOT NULL DEFAULT 0,
        `safe_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `raid_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `raid_told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `mob_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `inc` VARCHAR(12) NOT NULL DEFAULT '',
        `inc_seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `inc_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `memory` TEXT NOT NULL,
        `tended` INT UNSIGNED NOT NULL DEFAULT 0,
        `taken` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `next_at` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `city` (`city`),
        KEY `owner` (`userid`),
        KEY `due` (`next_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `live` is 1 while it is going on and NULL afterwards, so a block can be leaned on by one lot at a time. by_user 0 is the local mob
    "CREATE TABLE IF NOT EXISTS `v4_leans` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `block` INT UNSIGNED NOT NULL,
        `by_user` INT NOT NULL DEFAULT 0,
        `by_name` VARCHAR(80) NOT NULL,
        `against` INT NOT NULL DEFAULT 0,
        `live` TINYINT NULL DEFAULT 1,
        `state` VARCHAR(8) NOT NULL DEFAULT 'on',
        `moves` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `dmg` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `opens` INT UNSIGNED NOT NULL,
        `stood` TINYINT NOT NULL DEFAULT -1,
        `beaten` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `log` TEXT NOT NULL,
        `started` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one` (`block`, `live`),
        KEY `mine` (`by_user`, `live`),
        KEY `theirs` (`against`, `live`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // who from a gang has lent a hand, on either side: each of them once
    "CREATE TABLE IF NOT EXISTS `v4_lean_hands` (
        `lean` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `side` VARCHAR(4) NOT NULL,
        PRIMARY KEY (`lean`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a gang member keeping an eye on another's block: one block each
    "CREATE TABLE IF NOT EXISTS `v4_block_minders` (
        `userid` INT NOT NULL PRIMARY KEY,
        `block` INT UNSIGNED NOT NULL,
        `since` INT UNSIGNED NOT NULL,
        KEY `block` (`block`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what happened on a player's blocks, in plain words
    "CREATE TABLE IF NOT EXISTS `v4_block_news` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `block` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `tone` VARCHAR(4) NOT NULL DEFAULT '',
        `text` VARCHAR(255) NOT NULL,
        KEY `latest` (`userid`, `id`),
        KEY `old` (`at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the streets' share of the Monday money: once a week for each gang
    "CREATE TABLE IF NOT EXISTS `v4_block_pay` (
        `week` CHAR(8) NOT NULL,
        `gang` INT NOT NULL,
        `blocks` SMALLINT UNSIGNED NOT NULL,
        `money` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`week`, `gang`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_rackets_due', '0', 'int' FROM DUAL
        WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_rackets_due')",
];
