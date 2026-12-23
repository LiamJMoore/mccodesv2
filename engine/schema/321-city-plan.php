<?php
// Going for a city together: who earned what of a gang's influence, the city it has picked for the week, and which gangs have been told how a week went (engine/mods/TurfPlan.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_turf_by` (
    `week` CHAR(8) NOT NULL,
    `gang` INT NOT NULL,
    `city` INT NOT NULL,
    `userid` INT NOT NULL,
    `points` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `gang`, `city`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_turf_aim` (
    `week` CHAR(8) NOT NULL,
    `gang` INT NOT NULL,
    `city` INT NOT NULL,
    `by` INT NOT NULL DEFAULT 0,
    `at` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_turf_told` (
    `week` CHAR(8) NOT NULL,
    `gang` INT NOT NULL,
    `at` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`week`, `gang`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the week names began to be written down in: until the next one, some of the count is nobody's
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_turf_named', '" . date('o-\WW') . "', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_turf_named')",
];
