<?php
// What comes over a city that nobody in it did: a fire, a hard winter, a good year (engine/mods/Acts.php). `slot` is held while one is on: one to a city. `fund` is what the relief has in hand, moved only by act_fund().
// `short` 0 to 100, how much there is too little of. `watch`, `carried` and `found` are turns people did, counted in single statements. `don` and `verdict` are what the city made of whoever ran it
return [
'CREATE TABLE IF NOT EXISTS `v4_act` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kind` VARCHAR(10) NOT NULL,
    `slot` VARCHAR(20) DEFAULT NULL,
    `city` INT NOT NULL,
    `strength` TINYINT NOT NULL DEFAULT 2,
    `stage` VARCHAR(10) NOT NULL DEFAULT \'\',
    `title` VARCHAR(160) NOT NULL,
    `began` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(12) NOT NULL DEFAULT \'\',
    `staff` INT NOT NULL DEFAULT 0,
    `log_from` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `fund` BIGINT NOT NULL DEFAULT 0,
    `short` SMALLINT NOT NULL DEFAULT 0,
    `watch` INT NOT NULL DEFAULT 0,
    `carried` INT NOT NULL DEFAULT 0,
    `found` INT NOT NULL DEFAULT 0,
    `don` INT NOT NULL DEFAULT 0,
    `verdict` SMALLINT NOT NULL DEFAULT 0,
    `st` MEDIUMTEXT NOT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `slot` (`slot`),
    KEY `due` (`ended`, `next`),
    KEY `sort` (`kind`, `ended`),
    KEY `place` (`city`, `ended`),
    KEY `judged` (`don`, `ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
