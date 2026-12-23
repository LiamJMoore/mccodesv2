<?php
// The bench: every Monday every finished model in the city is given the same paper (engine/mods/LabBench.php). `model` is under nothing for one that belongs to a resident or a house of the city
return [
'CREATE TABLE IF NOT EXISTS `v4_lab_bench` (
    `week` INT UNSIGNED NOT NULL,
    `model` INT NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `class` TINYINT UNSIGNED NOT NULL,
    `name` VARCHAR(24) NOT NULL,
    `maker` VARCHAR(40) NOT NULL,
    `trade` VARCHAR(8) NOT NULL,
    `score` SMALLINT NOT NULL,
    `struck` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `model`),
    KEY `board` (`week`, `class`, `score`),
    KEY `mine` (`userid`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_lab_week', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_lab_week')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_lab_mw', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_lab_mw')",
];
