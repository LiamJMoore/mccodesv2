<?php
// The Fourth Column: where each player is in it, what they have done, what they have to show for it, and the post.
return [
    // `marks` is what this telling of the story remembers; `snaps` the same as it stood when each act began, for telling an act again
    "CREATE TABLE IF NOT EXISTS `v4_saga` (
        `userid` INT NOT NULL PRIMARY KEY,
        `run` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        `chapter` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `node` VARCHAR(20) NOT NULL DEFAULT 'start',
        `since` INT UNSIGNED NOT NULL,
        `base` TEXT NOT NULL,
        `marks` TEXT NOT NULL,
        `snaps` TEXT NOT NULL,
        `trail` TEXT NOT NULL,
        `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `finished` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the last thing each player did at each parting of the ways: what the city remembers, whatever is being told now
    "CREATE TABLE IF NOT EXISTS `v4_saga_marks` (
        `userid` INT NOT NULL,
        `mark` VARCHAR(20) NOT NULL,
        `value` VARCHAR(20) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `mark`),
        KEY `mark` (`mark`, `value`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_saga_log` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `run` SMALLINT UNSIGNED NOT NULL,
        `chapter` TINYINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `text` VARCHAR(500) NOT NULL,
        KEY `userid` (`userid`, `run`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_saga_things` (
        `userid` INT NOT NULL,
        `thing` VARCHAR(16) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `thing`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a letter is dated ahead when the chapter closes; it is not there until then. `answer` is the reply sent, from 1
    "CREATE TABLE IF NOT EXISTS `v4_saga_post` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `run` SMALLINT UNSIGNED NOT NULL,
        `letter` VARCHAR(16) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `seen` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `answer` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `once` (`userid`, `run`, `letter`),
        KEY `due` (`userid`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
