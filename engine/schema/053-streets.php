<?php
// Hitting the streets, and the people on the phone.
return [
    // `enc` is the encounter in front of the player now, '' for none; `seq` goes up with each new one, so a choice can be answered once
    "CREATE TABLE IF NOT EXISTS `v4_streets` (
        `userid` INT NOT NULL PRIMARY KEY,
        `district` VARCHAR(10) NOT NULL DEFAULT '',
        `enc` VARCHAR(16) NOT NULL DEFAULT '',
        `city` INT NOT NULL DEFAULT 0,
        `seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `took` INT UNSIGNED NOT NULL DEFAULT 0,
        `steps` INT UNSIGNED NOT NULL DEFAULT 0,
        `seen` TEXT NOT NULL,
        `memory` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_phone_contacts` (
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `trust` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `met` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `who`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a message may be dated ahead: it is not there until then
    "CREATE TABLE IF NOT EXISTS `v4_phone_msgs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `me` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `seen` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        `text` TEXT NOT NULL,
        KEY `waiting` (`userid`, `seen`, `at`),
        KEY `thread` (`userid`, `who`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `slot` is 'dot-3' for the third job of Dot's chain, a date for the day's job, a week for the week's: each is there once
    "CREATE TABLE IF NOT EXISTS `v4_phone_jobs` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(6) NOT NULL,
        `slot` VARCHAR(16) NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `way` CHAR(1) NOT NULL DEFAULT '',
        `state` VARCHAR(6) NOT NULL DEFAULT 'offer',
        `rings` INT UNSIGNED NOT NULL,
        `stat` VARCHAR(20) NOT NULL DEFAULT '',
        `target` INT UNSIGNED NOT NULL DEFAULT 0,
        `progress` INT UNSIGNED NOT NULL DEFAULT 0,
        `pay` INT UNSIGNED NOT NULL DEFAULT 0,
        `swapped` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `once` (`userid`, `slot`),
        KEY `counting` (`userid`, `state`, `stat`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
