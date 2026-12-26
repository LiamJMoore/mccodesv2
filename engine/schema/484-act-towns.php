<?php
// What each other city does about its neighbour's trouble (engine/mods/ActsRelief.php). `answer`: help, take, sell or none. `player`: 1 the Don there is a player and is asked nothing, 2 and has said something all the same
return [
'CREATE TABLE IF NOT EXISTS `v4_act_towns` (
    `act` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `don` INT NOT NULL DEFAULT 0,
    `player` TINYINT NOT NULL DEFAULT 0,
    `answer` VARCHAR(8) NOT NULL DEFAULT \'\',
    `score` SMALLINT NOT NULL DEFAULT 0,
    `why` VARCHAR(1000) NOT NULL DEFAULT \'[]\',
    `said` VARCHAR(255) NOT NULL DEFAULT \'\',
    `gave` BIGINT NOT NULL DEFAULT 0,
    `made` BIGINT NOT NULL DEFAULT 0,
    `room` INT NOT NULL DEFAULT 0,
    `took` INT NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`act`, `city`),
    KEY `due` (`act`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
