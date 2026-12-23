<?php
// The training diary: a row for each week in which a player trained, with what they put on and what their stats came to (engine/mods/GymBook.php)
return ["CREATE TABLE IF NOT EXISTS `v4_gym_weeks` (
    `userid` INT NOT NULL,
    `week` INT NOT NULL,
    `sessions` INT NOT NULL DEFAULT 0,
    `gain` DOUBLE NOT NULL DEFAULT 0,
    `strength` DOUBLE NOT NULL DEFAULT 0,
    `agility` DOUBLE NOT NULL DEFAULT 0,
    `guard` DOUBLE NOT NULL DEFAULT 0,
    `labour` DOUBLE NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `week`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
