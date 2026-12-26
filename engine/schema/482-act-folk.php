<?php
// Residents something happened to (engine/mods/ActsTown.php). `state`: 1 sleeps in a school hall, 2 is staying in another city, 3 was hurt, 4 is home again, 5 stayed where they went, 6 came for the gold
return [
'CREATE TABLE IF NOT EXISTS `v4_act_folk` (
    `act` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `cell` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `state` TINYINT NOT NULL DEFAULT 1,
    `from_city` INT NOT NULL DEFAULT 0,
    `to_city` INT NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`act`, `userid`),
    KEY `due` (`act`, `state`, `next`),
    KEY `who` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
