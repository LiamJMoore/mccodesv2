<?php
// What two cities have between them (engine/mods/NationTies.php): what is offered, what is in force and what is over. `a` asks, imposes or owes. `slot` is held for as long as a thing is offered or in force, so there is one of each kind to a pair
return [
'CREATE TABLE IF NOT EXISTS `v4_nation_deals` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(24) NULL,
    `kind` VARCHAR(8) NOT NULL,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `state` VARCHAR(6) NOT NULL DEFAULT \'on\',
    `don_a` INT NOT NULL DEFAULT 0,
    `don_b` INT NOT NULL DEFAULT 0,
    `waits` INT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `paid` BIGINT NOT NULL DEFAULT 0,
    `points` SMALLINT NOT NULL DEFAULT 0,
    `late` TINYINT NOT NULL DEFAULT 0,
    `days` SMALLINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `ends` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `said` VARCHAR(255) NOT NULL DEFAULT \'\',
    `why` VARCHAR(1500) NOT NULL DEFAULT \'[]\',
    `staff` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `slot` (`slot`),
    KEY `pair` (`a`, `b`, `at`),
    KEY `state` (`state`, `ended`),
    KEY `waits` (`waits`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_nation_look', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_nation_look')",
];
