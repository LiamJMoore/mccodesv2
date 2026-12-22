<?php
// Your Place: what is fitted in each room of a player's house, the garden, the safe, and the guest book
return ['CREATE TABLE IF NOT EXISTS `v4_home` (
    `userid` INT NOT NULL PRIMARY KEY,
    `will` INT NOT NULL,
    `stash` INT UNSIGNED NOT NULL DEFAULT 0,
    `crop` VARCHAR(12) NOT NULL DEFAULT \'\',
    `planted` INT UNSIGNED NOT NULL DEFAULT 0,
    `poured` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// room is NULL while a fitting is in storage; the unique key keeps two out of one room
'CREATE TABLE IF NOT EXISTS `v4_home_fittings` (
    `userid` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `level` TINYINT NOT NULL DEFAULT 1,
    `room` TINYINT NULL,
    PRIMARY KEY (`userid`, `kind`),
    UNIQUE KEY `one_a_room` (`userid`, `room`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_home_book` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `home` INT NOT NULL,
    `author` INT NOT NULL,
    `day` DATE NOT NULL,
    `text` VARCHAR(140) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `gone` TINYINT NOT NULL DEFAULT 0,
    UNIQUE KEY `one_a_day` (`home`, `author`, `day`),
    KEY `by_author` (`author`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
