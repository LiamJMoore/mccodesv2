<?php
return [
    // the people a player has hired. `hired_from` (day:city:place) is unique for a player, so a recruit is hired once
    'CREATE TABLE IF NOT EXISTS `v4_outfit` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `hired_from` VARCHAR(32) NOT NULL,
        `face` INT UNSIGNED NOT NULL,
        `name` VARCHAR(40) NOT NULL,
        `trade` VARCHAR(12) NOT NULL,
        `strength` VARCHAR(12) NOT NULL,
        `flaw` VARCHAR(12) NOT NULL,
        `level` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `xp` INT UNSIGNED NOT NULL DEFAULT 0,
        `loyalty` TINYINT UNSIGNED NOT NULL,
        `hired` INT UNSIGNED NOT NULL,
        `paid_until` INT UNSIGNED NOT NULL,
        `docked` INT UNSIGNED NOT NULL DEFAULT 0,
        `right_hand` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `errand` VARCHAR(8) NOT NULL DEFAULT \'\',
        `hours` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `ends` INT UNSIGNED NOT NULL DEFAULT 0,
        `cells_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `day` CHAR(10) NOT NULL DEFAULT \'\',
        `day_hours` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `last` VARCHAR(200) NOT NULL DEFAULT \'\',
        UNIQUE KEY `once` (`userid`, `hired_from`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
