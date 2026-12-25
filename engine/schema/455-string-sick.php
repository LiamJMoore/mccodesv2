<?php
// Residents who have caught what is going round (engine/mods/StringsSick.php): 0 have it and do not know, 1 in bed, 2 over it. Never a player
return [
'CREATE TABLE IF NOT EXISTS `v4_string_sick` (
    `string` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `state` TINYINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`string`, `userid`),
    KEY `due` (`string`, `state`, `until`),
    KEY `town` (`string`, `city`, `state`),
    KEY `who` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
