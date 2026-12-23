<?php
// The Big Blackout: the nights there have been, the map after each bell, what is being done in the bell that is running, who did what, who was out and how it was left, and what the gangs had planned (engine/mods/Blackout.php)
$setting = fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
"CREATE TABLE IF NOT EXISTS `v4_blackouts` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `pair` INT NOT NULL DEFAULT 0,
    `part` TINYINT NOT NULL DEFAULT 1,
    `state` VARCHAR(6) NOT NULL DEFAULT 'told',
    `starts` INT NOT NULL,
    `ends` INT NOT NULL,
    `bell` SMALLINT NOT NULL DEFAULT -1,
    `ending` VARCHAR(8) NOT NULL DEFAULT '',
    `people` INT NOT NULL DEFAULT 0,
    `story` TEXT NULL,
    `made_by` INT NOT NULL DEFAULT 0,
    `paid` TINYINT NOT NULL DEFAULT 0,
    KEY `by_state` (`state`, `starts`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one row a bell, written once: whoever works it out gets the same answer
"CREATE TABLE IF NOT EXISTS `v4_blackout_bells` (
    `night` INT NOT NULL,
    `bell` SMALLINT NOT NULL,
    `data` TEXT NOT NULL,
    PRIMARY KEY (`night`, `bell`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what each side has put in where, added up as it happens. In sixteen parts, so two hundred people never wait for one row
"CREATE TABLE IF NOT EXISTS `v4_blackout_tally` (
    `night` INT NOT NULL,
    `bell` SMALLINT NOT NULL,
    `place` TINYINT NOT NULL,
    `side` TINYINT NOT NULL,
    `shard` TINYINT NOT NULL,
    `n` INT NOT NULL DEFAULT 0,
    `power` INT NOT NULL DEFAULT 0,
    `bold` INT NOT NULL DEFAULT 0,
    `guard` INT NOT NULL DEFAULT 0,
    `water` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`night`, `bell`, `place`, `side`, `shard`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_blackout_moves` (
    `night` INT NOT NULL,
    `bell` SMALLINT NOT NULL,
    `userid` INT NOT NULL,
    `side` TINYINT NOT NULL,
    `place` TINYINT NOT NULL,
    `how` VARCHAR(8) NOT NULL,
    `ok` TINYINT NOT NULL DEFAULT 1,
    `says` TINYINT NOT NULL DEFAULT 0,
    `power` SMALLINT NOT NULL DEFAULT 0,
    `at` INT NOT NULL,
    PRIMARY KEY (`night`, `bell`, `userid`),
    KEY `by_player` (`night`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_blackout_people` (
    `night` INT NOT NULL,
    `userid` INT NOT NULL,
    `side` TINYINT NOT NULL,
    `post` TINYINT NOT NULL DEFAULT -1,
    `gang` INT NOT NULL DEFAULT 0,
    `ready` TINYINT NOT NULL DEFAULT 0,
    `spent` BIGINT NOT NULL DEFAULT 0,
    `oil` TINYINT NOT NULL DEFAULT 1,
    `turns` SMALLINT NOT NULL DEFAULT 0,
    `before` SMALLINT NOT NULL DEFAULT 0,
    `last` SMALLINT NOT NULL DEFAULT 0,
    `out_to` SMALLINT NOT NULL DEFAULT 0,
    `crossed` SMALLINT NOT NULL DEFAULT 0,
    `bold` SMALLINT NOT NULL DEFAULT 0,
    `miss` SMALLINT NOT NULL DEFAULT 0,
    `guard` SMALLINT NOT NULL DEFAULT 0,
    `water` SMALLINT NOT NULL DEFAULT 0,
    `places` VARCHAR(40) NOT NULL DEFAULT '',
    `named` SMALLINT NOT NULL DEFAULT 0,
    `exp` BIGINT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `gold` INT NOT NULL DEFAULT 0,
    `paid` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`night`, `userid`),
    KEY `sides` (`night`, `side`, `turns`),
    KEY `owed` (`night`, `paid`),
    KEY `by_player` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_blackout_gangs` (
    `night` INT NOT NULL,
    `gang` INT NOT NULL,
    `side` TINYINT NOT NULL,
    `place` TINYINT NOT NULL,
    `made_by` INT NOT NULL,
    `at` INT NOT NULL,
    PRIMARY KEY (`night`, `gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
$setting('engine_blackout', ''),
$setting('engine_blackout_due', '0'),
$setting('engine_blackout_next', ''),
$setting('engine_blackout_left', ''),
$setting('engine_blackout_auto', '1'),
];
