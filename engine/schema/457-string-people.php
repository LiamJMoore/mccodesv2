<?php
// Residents who had to leave a city that is under water (engine/mods/StringsFlood.php): 0 packing or on the road, 1 let in, 2 brought in by the back way, 3 on the embankment, 4 hurt or in a cell at a gate, 5 home again, 6 stayed where they were taken in
return [
'CREATE TABLE IF NOT EXISTS `v4_string_people` (
    `string` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `from_city` INT NOT NULL,
    `to_city` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `state` TINYINT NOT NULL DEFAULT 0,
    `tries` TINYINT NOT NULL DEFAULT 0,
    `tried` VARCHAR(80) NOT NULL DEFAULT \'\',
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`string`, `userid`),
    KEY `due` (`string`, `state`, `next`),
    KEY `town` (`string`, `to_city`, `state`),
    KEY `who` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
