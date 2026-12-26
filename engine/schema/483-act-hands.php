<?php
// The turns a player has done in one of these, by day and by job, and what they were paid (engine/mods/ActsWork.php)
return [
'CREATE TABLE IF NOT EXISTS `v4_act_hands` (
    `act` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `job` VARCHAR(8) NOT NULL,
    `n` INT NOT NULL DEFAULT 0,
    `paid` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`act`, `userid`, `day`, `job`),
    KEY `today` (`userid`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
