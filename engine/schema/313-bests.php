<?php
// The best a player has done (engine/mods/Bests.php). What the heists and the clean runs already knew is where those two begin
return [
    "CREATE TABLE IF NOT EXISTS `v4_bests` (
        `userid` INT NOT NULL,
        `what` VARCHAR(8) NOT NULL,
        `best` BIGINT NOT NULL DEFAULT 0,
        `was` BIGINT NOT NULL DEFAULT 0,
        `tries` INT NOT NULL DEFAULT 0,
        `at` INT NOT NULL DEFAULT 0,
        `told` TINYINT NOT NULL DEFAULT 1,
        PRIMARY KEY (`userid`, `what`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT IGNORE INTO `v4_bests` (`userid`, `what`, `best`, `tries`) SELECT `userid`, 'heist', `best`, 5 FROM `v4_heist_players` WHERE `best` > 0",
    "INSERT IGNORE INTO `v4_bests` (`userid`, `what`, `best`, `tries`) SELECT `userid`, 'clean', `best`, 10 FROM `v4_crime_streak` WHERE `best` > 0",
];
