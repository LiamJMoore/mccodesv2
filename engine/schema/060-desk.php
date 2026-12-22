<?php
// staff's own tools: what broke, what is slow (engine/mods/Health.php), and accounts that look alike (engine/mods/Accounts.php)
return ['CREATE TABLE IF NOT EXISTS `v4_faults` (
    `ref` CHAR(8) NOT NULL PRIMARY KEY,
    `what` TEXT NOT NULL,
    `place` TEXT NOT NULL,
    `trace` TEXT NOT NULL,
    `page` VARCHAR(60) NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `times` INT NOT NULL DEFAULT 1,
    `first_at` INT UNSIGNED NOT NULL,
    `last_at` INT UNSIGNED NOT NULL,
    KEY `newest` (`last_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_slow` (
    `page` VARCHAR(60) NOT NULL PRIMARY KEY,
    `times` INT NOT NULL DEFAULT 1,
    `total_ms` BIGINT NOT NULL,
    `worst_ms` INT NOT NULL,
    `queries` INT NOT NULL,
    `last_at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// a device is a random number in a cookie; only its fingerprint is kept here, and only for 90 days
'CREATE TABLE IF NOT EXISTS `v4_marks` (
    `mark` CHAR(32) NOT NULL,
    `userid` INT NOT NULL,
    `first_at` INT UNSIGNED NOT NULL,
    `last_at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`mark`, `userid`),
    KEY `old` (`last_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_households` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `why` VARCHAR(400) NOT NULL,
    `made_by` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_household_members` (
    `userid` INT NOT NULL,
    `house` INT NOT NULL,
    PRIMARY KEY (`userid`, `house`),
    KEY `members` (`house`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_account_notes` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `author` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `text` VARCHAR(1000) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_account_note_on` (
    `userid` INT NOT NULL,
    `note` INT NOT NULL,
    PRIMARY KEY (`userid`, `note`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
