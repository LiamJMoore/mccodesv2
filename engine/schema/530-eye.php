<?php
// The world, hour by hour (engine/mods/Eye.php): every city, every way between two of them, and what was worth looking at. The hour is there when its line in v4_eye_hour is
return [
'CREATE TABLE IF NOT EXISTS `v4_eye_city` (
    `hour` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `folk` INT UNSIGNED NOT NULL DEFAULT 0,
    `players` INT UNSIGNED NOT NULL DEFAULT 0,
    `ward` INT UNSIGNED NOT NULL DEFAULT 0,
    `cells` INT UNSIGNED NOT NULL DEFAULT 0,
    `sick` INT UNSIGNED NOT NULL DEFAULT 0,
    `fights` INT UNSIGNED NOT NULL DEFAULT 0,
    `wars` INT UNSIGNED NOT NULL DEFAULT 0,
    `hits` INT UNSIGNED NOT NULL DEFAULT 0,
    `opened` INT UNSIGNED NOT NULL DEFAULT 0,
    `closed` INT UNSIGNED NOT NULL DEFAULT 0,
    `moved` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `mood` SMALLINT NOT NULL DEFAULT 0,
    `arrived` INT UNSIGNED NOT NULL DEFAULT 0,
    `don` INT NOT NULL DEFAULT 0,
    `runs` VARCHAR(80) NOT NULL DEFAULT \'\',
    `party` VARCHAR(8) NOT NULL DEFAULT \'\',
    `gang` INT NOT NULL DEFAULT 0,
    `gang_name` VARCHAR(255) NOT NULL DEFAULT \'\',
    `holds` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `odd` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`hour`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_eye_route` (
    `hour` INT UNSIGNED NOT NULL,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `n` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`hour`, `a`, `b`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_eye_hour` (
    `hour` INT UNSIGNED NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `folk` INT UNSIGNED NOT NULL DEFAULT 0,
    `fights` INT UNSIGNED NOT NULL DEFAULT 0,
    `moved` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `arrived` INT UNSIGNED NOT NULL DEFAULT 0,
    `ward` INT UNSIGNED NOT NULL DEFAULT 0,
    `sick` INT UNSIGNED NOT NULL DEFAULT 0,
    `head` VARCHAR(80) NOT NULL DEFAULT \'\',
    `feed` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// who has landed since the last count
'ALTER TABLE `v4_travellers` ADD KEY `landed` (`landed`, `origin`, `city`)',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_eye_rev', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_eye_rev')",
];
