<?php
// A private notebook and a list of targets (engine/mods/Notebook.php, Contacts.php), and a key for finding people (engine/mods/Seek.php)
return [
// what a player has written about another: one line each
"CREATE TABLE IF NOT EXISTS `v4_notes` (
    `userid` INT NOT NULL,
    `about` INT NOT NULL,
    `colour` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `text` VARCHAR(1500) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`userid`, `about`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// free pages. `mark` comes with the form a page was begun on, so the same form sent twice is one page; `rev` counts the times it was saved
"CREATE TABLE IF NOT EXISTS `v4_notebook` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `mark` CHAR(16) NOT NULL,
    `title` VARCHAR(600) NOT NULL DEFAULT '',
    `text` TEXT NOT NULL,
    `rev` INT UNSIGNED NOT NULL DEFAULT 1,
    `at` INT UNSIGNED NOT NULL,
    UNIQUE KEY `begun` (`userid`, `mark`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_targets` (
    `tg_ID` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `tg_ADDER` INT NOT NULL,
    `tg_ADDED` INT NOT NULL,
    UNIQUE KEY `once` (`tg_ADDER`, `tg_ADDED`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
