<?php
// The acts. Their fame belongs to the whole game: whoever books them moves it. A row is made the first time an act plays.
return [
    "CREATE TABLE IF NOT EXISTS `v4_acts` (
        `act` VARCHAR(10) NOT NULL PRIMARY KEY,
        `fame` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `was` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `week` CHAR(8) NOT NULL DEFAULT '',
        `day` DATE NULL,
        `today` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `stage` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `away_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `made_by` INT NOT NULL DEFAULT 0,
        `rounds` TINYINT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what an act thinks of a club's owner, and how much of their fame that owner had a hand in
    "CREATE TABLE IF NOT EXISTS `v4_club_acts` (
        `userid` INT NOT NULL,
        `act` VARCHAR(10) NOT NULL,
        `nights` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `bond` SMALLINT NOT NULL DEFAULT 0,
        `gave` INT NOT NULL DEFAULT 0,
        `last` DATE NULL,
        PRIMARY KEY (`userid`, `act`),
        KEY `by_act` (`act`, `gave`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
