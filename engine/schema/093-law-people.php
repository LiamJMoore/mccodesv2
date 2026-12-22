<?php
// The law: players who stand up for each other, and who sat on which day's jury.
return [
    "CREATE TABLE IF NOT EXISTS `v4_law_stood` (
        `case_id` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `worth` TINYINT UNSIGNED NOT NULL,
        PRIMARY KEY (`case_id`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_law_votes` (
        `day` DATE NOT NULL,
        `userid` INT NOT NULL,
        `guilty` TINYINT UNSIGNED NOT NULL,
        `was_right` TINYINT UNSIGNED NOT NULL,
        PRIMARY KEY (`day`, `userid`),
        KEY `by_player` (`userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
