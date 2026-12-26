<?php
// A short war between two cities (engine/mods/NationWar.php). `slot` is held by the one that is on and empty from the peace on: two clicks make one. `a` sent the letter and `b` got it; `front` is above nought when `a` has the better of it.
// `ended` is the peace. v4_nation_war_people is who stood on the front (kind v; `side` a or b) and who left the losing side (kind r). state: 0 on the front, 1 hurt, or away for a refugee; and then for good:
// 5 stood down or went home, 6 stayed, 7 moved of their own accord. v4_nation_war_signs is which players have signed for peace
return [
'CREATE TABLE IF NOT EXISTS `v4_nation_wars` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(8) DEFAULT NULL,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `phase` VARCHAR(8) NOT NULL DEFAULT \'talk\',
    `front` SMALLINT NOT NULL DEFAULT 0,
    `why` VARCHAR(120) NOT NULL DEFAULT \'\',
    `began` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(8) NOT NULL DEFAULT \'\',
    `won` INT NOT NULL DEFAULT 0,
    `st` MEDIUMTEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_war_people` (
    `war` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `kind` CHAR(1) NOT NULL,
    `side` CHAR(1) NOT NULL,
    `from_city` INT NOT NULL,
    `to_city` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `state` TINYINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`war`, `userid`),
    KEY `who` (`userid`, `state`),
    KEY `due` (`war`, `kind`, `state`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_nation_war_signs` (
    `war` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`war`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
