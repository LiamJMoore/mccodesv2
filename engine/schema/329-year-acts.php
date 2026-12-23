<?php
// What people do at the year's festivals (engine/mods/YearActs.php): one thing a day each, who has a chair or a mask, and what the whole city has added up to.
return [
    // one row a day for each player, so the key is what makes it once. who: the other person in it. pick, says: what was chosen
    'CREATE TABLE IF NOT EXISTS `v4_year_acts` (
        `event` VARCHAR(20) NOT NULL,
        `userid` INT NOT NULL,
        `day` INT UNSIGNED NOT NULL,
        `pick` SMALLINT NOT NULL DEFAULT 0,
        `says` SMALLINT NOT NULL DEFAULT 0,
        `who` INT NOT NULL DEFAULT 0,
        `ok` TINYINT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`event`, `userid`, `day`),
        KEY `about` (`event`, `who`, `day`),
        KEY `lately` (`event`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // a place kept for the whole festival: a chair at the table, a mask, a plea on the clerk\'s desk. spot is NULL where there is nothing to number
    'CREATE TABLE IF NOT EXISTS `v4_year_places` (
        `event` VARCHAR(20) NOT NULL,
        `userid` INT NOT NULL,
        `spot` INT NULL,
        `pick` SMALLINT NOT NULL DEFAULT 0,
        `data` VARCHAR(600) NOT NULL DEFAULT \'\',
        `found_by` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`event`, `userid`),
        UNIQUE KEY `one_each` (`event`, `spot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'CREATE TABLE IF NOT EXISTS `v4_year_city` (
        `event` VARCHAR(20) NOT NULL PRIMARY KEY,
        `n` INT UNSIGNED NOT NULL DEFAULT 0,
        `goal` INT UNSIGNED NOT NULL DEFAULT 15,
        `done_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `done_by` INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'ALTER TABLE `v4_year` ADD COLUMN `acts` TINYINT UNSIGNED NOT NULL DEFAULT 0',       // days on which they took part...
    'ALTER TABLE `v4_year` ADD COLUMN `acted` INT UNSIGNED NOT NULL DEFAULT 0',          // ...and the last of them, as 20261223
];
