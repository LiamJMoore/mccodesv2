<?php
// A talent one of them was given (engine/mods/GodGifts.php), and an idea somebody has had put in their head (engine/mods/GodWhisper.php). One of each to a resident
return [
'CREATE TABLE IF NOT EXISTS `v4_god_talents` (
    `userid` INT NOT NULL PRIMARY KEY,
    `talent` VARCHAR(12) NOT NULL,
    `act` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `day` DATE DEFAULT NULL,
    `got` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_god_ideas` (
    `userid` INT NOT NULL PRIMARY KEY,
    `act` INT UNSIGNED NOT NULL,
    `idea` VARCHAR(12) NOT NULL,
    `other` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL,
    KEY `until` (`until`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
