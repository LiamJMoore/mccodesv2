<?php
// Those who want Old Man Harrow gone and say so (engine/mods/NationRising.php): one row for each movement, everything that was done to anybody in one, and which players took a pamphlet.
// `slot` is held while one is on, so there is only ever one. `st`: grievance, leaders, chapters, demands and what weighs at the moment
// Memory: `open` is from when anybody may read the line (0: only his room), `due` when the price of it is asked (0: it has been, or there is none), `odds` in a hundred that it is
return [
'CREATE TABLE IF NOT EXISTS `v4_nation_rising` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(4) DEFAULT NULL,
    `name` VARCHAR(80) NOT NULL,
    `grief` VARCHAR(12) NOT NULL,
    `line` VARCHAR(255) NOT NULL DEFAULT \'\',
    `city` INT NOT NULL DEFAULT 0,
    `stage` VARCHAR(12) NOT NULL DEFAULT \'whispers\',
    `stage_at` INT UNSIGNED NOT NULL,
    `strength` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `most` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `took` BIGINT NOT NULL DEFAULT 0,
    `signs` INT UNSIGNED NOT NULL DEFAULT 0,
    `homes` INT UNSIGNED NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_memory` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `rising` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `what` VARCHAR(12) NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `city` INT NOT NULL DEFAULT 0,
    `line` VARCHAR(255) NOT NULL,
    `money` BIGINT NOT NULL DEFAULT 0,
    `open` INT UNSIGNED NOT NULL DEFAULT 0,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `odds` TINYINT UNSIGNED NOT NULL DEFAULT 100,
    KEY `due` (`due`),
    KEY `at` (`at`),
    KEY `rising` (`rising`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_pamphlets` (
    `rising` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `takes` TINYINT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`rising`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
