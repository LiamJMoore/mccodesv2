<?php
// City projects (engine/mods/CityProjects.php): what a Don has built, or given away, with millions out of the city fund. `left`: what has still to be paid out, `last`: whose door was last knocked on, `next`: when more of it
// is due, 0 when all of it is. `homes`: how many it adds. And the Dons who helped themselves (CityBent.php): `state` 0 nobody knows, 1 nobody ever will, 2 found out
return [
"CREATE TABLE IF NOT EXISTS `v4_city_projects` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `who` INT NOT NULL,
    `cost` BIGINT NOT NULL,
    `left` BIGINT NOT NULL DEFAULT 0,
    `each` BIGINT NOT NULL DEFAULT 0,
    `last` INT NOT NULL DEFAULT 0,
    `heads` INT NOT NULL DEFAULT 0,
    `homes` INT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `opens` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `told` TINYINT NOT NULL DEFAULT 0,
    KEY `city` (`city`, `kind`, `at`),
    KEY `next` (`next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_city_bent` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `week` VARCHAR(12) NOT NULL,
    `who` INT NOT NULL,
    `amount` BIGINT NOT NULL,
    `odds` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `state` TINYINT NOT NULL DEFAULT 0,
    `back` BIGINT NOT NULL DEFAULT 0,
    KEY `due` (`state`, `due`),
    KEY `who` (`who`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_projects', '' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_projects')",
];
