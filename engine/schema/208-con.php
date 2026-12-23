<?php
// The long con (engine/mods/Con.php): each player's marks and what they have told them, who took which part, how it ended, and who will be back
return [
"CREATE TABLE IF NOT EXISTS `v4_con` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `mark` VARCHAR(12) NOT NULL,
    `hat` TINYINT NOT NULL DEFAULT 0,
    `persona` VARCHAR(12) NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `met` INT NOT NULL,
    `last_day` VARCHAR(10) NOT NULL DEFAULT '',
    `days` SMALLINT NOT NULL DEFAULT 0,
    `prep_day` VARCHAR(10) NOT NULL DEFAULT '',
    `trust` SMALLINT NOT NULL DEFAULT 0,
    `doubt` SMALLINT NOT NULL DEFAULT 0,
    `seq` INT NOT NULL DEFAULT 0,
    `play` VARCHAR(12) NOT NULL DEFAULT '',
    `cuff` VARCHAR(255) NOT NULL DEFAULT '',
    `spent` BIGINT NOT NULL DEFAULT 0,
    `take` BIGINT NOT NULL DEFAULT 0,
    `end` VARCHAR(8) NOT NULL DEFAULT '',
    `ended` INT NOT NULL DEFAULT 0,
    `data` MEDIUMTEXT NOT NULL,
    KEY `mine` (`userid`, `state`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_con_known` (
    `userid` INT NOT NULL,
    `mark` VARCHAR(12) NOT NULL,
    `times` INT NOT NULL DEFAULT 0,
    `end` VARCHAR(8) NOT NULL DEFAULT '',
    `at` INT NOT NULL DEFAULT 0,
    `back_at` INT NOT NULL DEFAULT 0,
    `persona` VARCHAR(12) NOT NULL DEFAULT '',
    `lies` TEXT NOT NULL,
    `cuff` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`userid`, `mark`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_con_me` (
    `userid` INT NOT NULL PRIMARY KEY,
    `points` INT NOT NULL DEFAULT 0,
    `jobs` INT NOT NULL DEFAULT 0,
    `parts` INT NOT NULL DEFAULT 0,
    `best` BIGINT NOT NULL DEFAULT 0,
    `cast` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_con_parts` (
    `con` INT NOT NULL,
    `role` VARCHAR(8) NOT NULL,
    `boss` INT NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `npc` VARCHAR(12) NOT NULL DEFAULT '',
    `state` VARCHAR(8) NOT NULL DEFAULT 'asked',
    `at` INT NOT NULL,
    `quality` SMALLINT NOT NULL DEFAULT 0,
    `look` VARCHAR(12) NOT NULL DEFAULT '',
    `said` VARCHAR(500) NOT NULL DEFAULT '',
    `paid` BIGINT NOT NULL DEFAULT 0,
    `paid_at` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`con`, `role`),
    KEY `theirs` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
