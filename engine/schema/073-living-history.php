<?php
// The storyline of each month: who leaned which way while it ran, and how it is remembered. `names` is who mattered, as it was then
return ['CREATE TABLE IF NOT EXISTS `v4_living_weight` (
    `month` CHAR(7) NOT NULL,
    `userid` INT NOT NULL,
    `a` DOUBLE NOT NULL DEFAULT 0,
    `b` DOUBLE NOT NULL DEFAULT 0,
    PRIMARY KEY (`month`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_living_history` (
    `month` CHAR(7) NOT NULL PRIMARY KEY,
    `arc` VARCHAR(16) NOT NULL,
    `ending` CHAR(1) NOT NULL,
    `a` VARCHAR(8) NOT NULL,
    `b` VARCHAR(8) NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `share` TINYINT NOT NULL DEFAULT 50,
    `people` INT NOT NULL DEFAULT 0,
    `names` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
