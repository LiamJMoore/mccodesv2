<?php
// Crew heists: the job, who is on it, and what each player has to do with heists at the moment.
return [
    "CREATE TABLE IF NOT EXISTS `v4_heists` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `job` VARCHAR(16) NOT NULL,
        `leader` INT NOT NULL,
        `city` INT NOT NULL DEFAULT 0,
        `gang` INT NOT NULL DEFAULT 0,
        `share` VARCHAR(8) NOT NULL DEFAULT 'none',
        `state` VARCHAR(8) NOT NULL DEFAULT 'lobby',
        `phase` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `heat` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `take` INT UNSIGNED NOT NULL DEFAULT 0,
        `prep` VARCHAR(60) NOT NULL DEFAULT '',
        `outlay` INT UNSIGNED NOT NULL DEFAULT 0,
        `log` TEXT NOT NULL,
        `rev` INT UNSIGNED NOT NULL DEFAULT 1,
        `created` INT UNSIGNED NOT NULL,
        `touched` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `by_state` (`state`, `touched`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // userid 0 is a hired hand. One row for each place, so a place is taken once.
    "CREATE TABLE IF NOT EXISTS `v4_heist_crew` (
        `heist` INT UNSIGNED NOT NULL,
        `role` VARCHAR(12) NOT NULL,
        `userid` INT NOT NULL DEFAULT 0,
        `ready` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `fee` INT UNSIGNED NOT NULL DEFAULT 0,
        `joined` INT UNSIGNED NOT NULL,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `exp` INT UNSIGNED NOT NULL DEFAULT 0,
        `jail` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `hospital` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`heist`, `role`),
        KEY `by_player` (`userid`, `heist`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `heist` is the crew the player is in now, 0 for none: a player joins with UPDATE ... WHERE heist = 0, so they are in one at most
    "CREATE TABLE IF NOT EXISTS `v4_heist_players` (
        `userid` INT NOT NULL PRIMARY KEY,
        `heist` INT UNSIGNED NOT NULL DEFAULT 0,
        `report` INT UNSIGNED NOT NULL DEFAULT 0,
        `free_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `best` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
