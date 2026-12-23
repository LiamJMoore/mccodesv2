<?php
// The story each trade has (engine/careers/trades/): how far somebody is, which way it leans, and how it was settled last time at each firm.
return [
    // `due` is the shift, counted over their whole life, from which the next part may come. `steps` is what they did in each part: a way and whether it came off, "0+2-1+"
    "CREATE TABLE IF NOT EXISTS `v4_career_tale` (
        `userid` INT NOT NULL,
        `trade` VARCHAR(8) NOT NULL,
        `job` INT NOT NULL,
        `part` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `due` INT UNSIGNED NOT NULL DEFAULT 0,
        `a` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `b` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `c` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `steps` VARCHAR(20) NOT NULL DEFAULT '',
        `before` CHAR(1) NOT NULL DEFAULT '',
        `before_by` INT NOT NULL DEFAULT 0,
        `ended` CHAR(1) NOT NULL DEFAULT '',
        `ended_day` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `trade`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_career_house` (
        `job` INT NOT NULL PRIMARY KEY,
        `how` CHAR(1) NOT NULL DEFAULT '',
        `userid` INT NOT NULL DEFAULT 0,
        `day` INT UNSIGNED NOT NULL DEFAULT 0,
        `times` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
