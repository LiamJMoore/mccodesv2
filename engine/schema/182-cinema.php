<?php
// LMCodes: the Picture House (engine/mods/Cinema.php): each week's bill, who is in each picture, and one vote a player.
return [
    // `data` is JSON: the scenes, with people as {0}, {1}... and never a name of a player in it. `size` is how big the deed was, and settles a tied vote
    "CREATE TABLE IF NOT EXISTS `v4_pictures` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `week` CHAR(8) NOT NULL,
        `place` TINYINT UNSIGNED NOT NULL,
        `genre` VARCHAR(12) NOT NULL,
        `title` VARCHAR(160) NOT NULL,
        `data` TEXT NOT NULL,
        `size` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `house` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `city` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        `made` INT UNSIGNED NOT NULL,
        `votes` INT UNSIGNED NOT NULL DEFAULT 0,
        `state` VARCHAR(6) NOT NULL DEFAULT 'on',
        UNIQUE KEY `once` (`week`, `place`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `credit`: 0 as the house rule has it, 1 they want their name on this one, 2 they do not. `prize`: the brass usher, given when the week is counted
    "CREATE TABLE IF NOT EXISTS `v4_picture_cast` (
        `picture` INT UNSIGNED NOT NULL,
        `n` TINYINT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `role` VARCHAR(6) NOT NULL DEFAULT 'star',
        `credit` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `prize` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`picture`, `n`),
        KEY `who` (`userid`, `prize`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_picture_votes` (
        `week` CHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `picture` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`week`, `userid`),
        KEY `of` (`picture`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the week whose bill has been seen to: the row everybody queues for. The first bill is made when somebody first looks
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_cinema_week', '" . date('o-\\WW') . "', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_cinema_week')",
];
