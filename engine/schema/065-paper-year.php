<?php
// What players write for the paper, and the year's events with what each player did in them.
return [
    'CREATE TABLE IF NOT EXISTS `v4_paper` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `title` VARCHAR(800) NOT NULL,
        `body` TEXT NOT NULL,
        `state` ENUM(\'sent\',\'approved\',\'returned\',\'withdrawn\',\'printed\',\'pulled\') NOT NULL DEFAULT \'sent\',
        `sent` INT UNSIGNED NOT NULL,
        `editor` INT NOT NULL DEFAULT 0,
        `decided` INT UNSIGNED NOT NULL DEFAULT 0,
        `why` VARCHAR(1500) NOT NULL DEFAULT \'\',
        `week` CHAR(8) NOT NULL DEFAULT \'\',
        KEY `queue` (`state`, `id`),
        KEY `edition` (`week`, `state`, `id`),
        KEY `mine` (`userid`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_paper_editors` (
        `userid` INT NOT NULL PRIMARY KEY,
        `chosen_by` INT NOT NULL,
        `since` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_paper_tips` (
        `piece` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `amount` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`piece`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_year` (
        `event` VARCHAR(20) NOT NULL,
        `userid` INT NOT NULL,
        `a` INT UNSIGNED NOT NULL DEFAULT 0,
        `b` INT UNSIGNED NOT NULL DEFAULT 0,
        `taken` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`event`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_keepsakes` (
        `userid` INT NOT NULL,
        `kind` VARCHAR(12) NOT NULL,
        `year` SMALLINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `kind`, `year`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
