<?php
// How often a player has pulled off each crime, and how many crimes in a row have gone clean.
return ['CREATE TABLE IF NOT EXISTS `v4_crime_mastery` (
    `userid` INT NOT NULL,
    `crime` INT NOT NULL,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `crime`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1', 'CREATE TABLE IF NOT EXISTS `v4_crime_streak` (
    `userid` INT NOT NULL PRIMARY KEY,
    `streak` INT UNSIGNED NOT NULL DEFAULT 0,
    `best` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
