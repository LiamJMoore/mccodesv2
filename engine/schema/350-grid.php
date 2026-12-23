<?php
// The Grid (engine/mods/Grid.php, GridMarket.php): the city's electricity, half hour by half hour, and the plant players own in it.
return [
// one row: the last half hour that has been worked out, and what the city has been told lately
"CREATE TABLE IF NOT EXISTS `v4_grid_house` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `slot` INT UNSIGNED NOT NULL DEFAULT 0,
    `top` INT NOT NULL DEFAULT 0,
    `top_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `said` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_grid_house` (`id`) VALUES (1)",
// a half hour, once it is written, never changes: slot is the time over 1800. wind and sun are percent of full for each city, far the price over the water,
// gas what fuel costs a MWh, res what standing by is paid (cents for a MW for an hour), hz the lowest the frequency went, in thousandths
"CREATE TABLE IF NOT EXISTS `v4_grid_slots` (
    `slot` INT UNSIGNED NOT NULL PRIMARY KEY,
    `demand` INT NOT NULL,
    `supply` INT NOT NULL,
    `room` INT NOT NULL,
    `price` INT NOT NULL,
    `hz` INT NOT NULL,
    `state` TINYINT NOT NULL,
    `trip` VARCHAR(12) NOT NULL DEFAULT '',
    `trip_at` SMALLINT NOT NULL DEFAULT 0,
    `wind` VARCHAR(64) NOT NULL,
    `sun` VARCHAR(64) NOT NULL,
    `far` INT NOT NULL,
    `gas` INT NOT NULL,
    `res` INT NOT NULL,
    `mix` VARCHAR(400) NOT NULL,
    `why` VARCHAR(200) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what players own. kw: its size; cond and soc in thousandths of a percent; due and earned in cents; settled the last half hour that has been paid
"CREATE TABLE IF NOT EXISTS `v4_grid_plants` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `size` TINYINT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `kw` INT UNSIGNED NOT NULL,
    `paid` BIGINT NOT NULL,
    `bought` INT UNSIGNED NOT NULL,
    `mode` VARCHAR(8) NOT NULL DEFAULT '',
    `bid` INT NOT NULL DEFAULT 0,
    `plan` VARCHAR(16) NOT NULL DEFAULT '',
    `fix` INT NOT NULL DEFAULT 0,
    `fix_to` INT UNSIGNED NOT NULL DEFAULT 0,
    `turned` INT UNSIGNED NOT NULL DEFAULT 0,
    `cond` INT NOT NULL DEFAULT 100000,
    `soc` INT NOT NULL DEFAULT 0,
    `hot` TINYINT NOT NULL DEFAULT 0,
    `out_from` INT UNSIGNED NOT NULL DEFAULT 0,
    `out_to` INT UNSIGNED NOT NULL DEFAULT 0,
    `out_why` VARCHAR(8) NOT NULL DEFAULT '',
    `due` BIGINT NOT NULL DEFAULT 0,
    `earned` BIGINT NOT NULL DEFAULT 0,
    `mwh` BIGINT NOT NULL DEFAULT 0,
    `book` VARCHAR(255) NOT NULL DEFAULT '',
    `settled` INT UNSIGNED NOT NULL,
    KEY `owner` (`userid`),
    KEY `running` (`settled`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what people did for the system or against it, day by day (grid_deed())
"CREATE TABLE IF NOT EXISTS `v4_grid_deeds` (
    `day` INT UNSIGNED NOT NULL,
    `what` VARCHAR(10) NOT NULL,
    `userid` INT NOT NULL,
    `n` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `what`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_grid_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_grid_due')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_grid_note', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_grid_note')",
];
