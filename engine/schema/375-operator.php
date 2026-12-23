<?php
// The machine that runs the grid: its commissions (a long story each), who read the sheets and what they said to it, who said what to each question, who should go dark first, one check a day, and the log (engine/mods/Operator.php)
$setting = fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
"CREATE TABLE IF NOT EXISTS `v4_operator` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `story` VARCHAR(10) NOT NULL,
    `before` VARCHAR(8) NOT NULL DEFAULT '',
    `state` VARCHAR(4) NOT NULL DEFAULT 'on',
    `began` INT NOT NULL DEFAULT 0,
    `chapter` TINYINT NOT NULL DEFAULT 1,
    `chapter_began` INT NOT NULL DEFAULT 0,
    `chapter_ends` INT NOT NULL DEFAULT 0,
    `need` INT NOT NULL DEFAULT 1,
    `signed` INT NOT NULL DEFAULT 0,
    `players` INT NOT NULL DEFAULT 0,
    `reach` TINYINT NOT NULL DEFAULT 45,
    `candour` TINYINT NOT NULL DEFAULT 50,
    `picks` TEXT NULL,
    `cuts` TEXT NULL,
    `cut` VARCHAR(80) NOT NULL DEFAULT '',
    `cut_at` INT NOT NULL DEFAULT 0,
    `cut_ends` INT NOT NULL DEFAULT 0,
    `day` INT NOT NULL DEFAULT 0,
    `ending` VARCHAR(8) NOT NULL DEFAULT '',
    `closed_at` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_operator_people` (
    `season` INT NOT NULL,
    `userid` INT NOT NULL,
    `days` SMALLINT NOT NULL DEFAULT 0,
    `caught` SMALLINT NOT NULL DEFAULT 0,
    `card` VARCHAR(12) NOT NULL DEFAULT '',
    `kept` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`season`, `userid`),
    KEY `by_player` (`userid`, `season`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one voice to a player for each question, and they may change their mind until it is counted
"CREATE TABLE IF NOT EXISTS `v4_operator_votes` (
    `season` INT NOT NULL,
    `chapter` TINYINT NOT NULL,
    `userid` INT NOT NULL,
    `pick` CHAR(1) NOT NULL,
    `at` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`season`, `chapter`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_operator_lists` (
    `season` INT NOT NULL,
    `userid` INT NOT NULL,
    `first` VARCHAR(8) NOT NULL,
    `last` VARCHAR(8) NOT NULL,
    PRIMARY KEY (`season`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one sheet a day for each player: what they said was wrong with it, and whether it was
"CREATE TABLE IF NOT EXISTS `v4_operator_checks` (
    `userid` INT NOT NULL,
    `day` INT NOT NULL,
    `season` INT NOT NULL,
    `pick` VARCHAR(8) NOT NULL,
    `ok` TINYINT NOT NULL DEFAULT 0,
    `money` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`),
    KEY `by_day` (`season`, `day`, `ok`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_operator_log` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `season` INT NOT NULL,
    `at` INT NOT NULL,
    `tone` VARCHAR(6) NOT NULL DEFAULT '',
    `userid` INT NOT NULL DEFAULT 0,
    `text` VARCHAR(300) NOT NULL,
    KEY `by_season` (`season`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
$setting('engine_operator', ''),
$setting('engine_operator_left', ''),
$setting('engine_operator_due', (string)(time() + 6 * 3600)),
];
