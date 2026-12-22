<?php
// A fight in progress, and for a few days afterwards the record of it. One open fight ('on' or 'won') per attacker.
return ['CREATE TABLE IF NOT EXISTS `v4_fights` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `attacker` INT NOT NULL,
    `defender` INT NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL,
    `ending` VARCHAR(12) NOT NULL DEFAULT "",
    `turn` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `a_hp` INT NOT NULL,
    `a_max` INT NOT NULL,
    `a_edge` TINYINT NOT NULL DEFAULT 0,
    `d_hp` INT NOT NULL,
    `d_max` INT NOT NULL,
    `d_edge` TINYINT NOT NULL DEFAULT 0,
    `tell` VARCHAR(8) NOT NULL,
    `slot` VARCHAR(10) NOT NULL DEFAULT "",
    `pace` DOUBLE NOT NULL DEFAULT 1,
    `kit` TEXT NOT NULL,
    `log` MEDIUMTEXT NOT NULL,
    `started` INT UNSIGNED NOT NULL,
    `acted` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `attacker_state` (`attacker`, `state`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
