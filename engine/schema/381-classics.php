<?php
// The Lock-up: the classic a player found a home for in a week (engine/mods/MotorsClassics.php). The key is the rule: one a week, whoever takes it.
return [
    "CREATE TABLE IF NOT EXISTS `v4_motor_placed` (
        `userid` INT NOT NULL,
        `week` CHAR(8) NOT NULL,
        `who` VARCHAR(10) NOT NULL,
        `model` VARCHAR(16) NOT NULL,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `week`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
