<?php
return [
    // stakes with the house, one to a bout. `pays` is what a hundred comes back as, stake included
    'CREATE TABLE IF NOT EXISTS `v4_corner_bets` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `bout` INT UNSIGNED NOT NULL,
        `fighter` INT UNSIGNED NOT NULL,
        `stake` INT UNSIGNED NOT NULL,
        `pays` SMALLINT UNSIGNED NOT NULL,
        `state` VARCHAR(5) NOT NULL DEFAULT \'open\',
        `at` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once` (`userid`, `bout`),
        KEY `on_bout` (`bout`, `state`),
        KEY `mine` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // what each of the other stables thinks of a player, from -100 to 100: up is a grudge
    'CREATE TABLE IF NOT EXISTS `v4_corner_feuds` (
        `userid` INT NOT NULL,
        `stable` TINYINT UNSIGNED NOT NULL,
        `grudge` SMALLINT NOT NULL DEFAULT 0,
        `won` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `lost` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `stable`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_corner_belts` (
        `weight` TINYINT UNSIGNED NOT NULL,
        `belt` VARCHAR(5) NOT NULL,
        `fighter` INT UNSIGNED NOT NULL DEFAULT 0,
        `since` INT UNSIGNED NOT NULL DEFAULT 0,
        `defended` INT UNSIGNED NOT NULL DEFAULT 0,
        `last` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`weight`, `belt`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // somebody at the door, now or in a few days: `kind` is a key of \'knocks\' in engine/corner/people.php
    'CREATE TABLE IF NOT EXISTS `v4_corner_knocks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `fighter` INT UNSIGNED NOT NULL DEFAULT 0,
        `stable` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(4) NOT NULL DEFAULT \'open\',
        KEY `waiting` (`userid`, `state`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // one row: which card the town is up to, and when there is next something to do
    'CREATE TABLE IF NOT EXISTS `v4_corner_town` (
        `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        `due` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
