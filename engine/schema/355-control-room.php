<?php
// The control room and the field (engine/mods/Control.php). One row for each player who has been there, and a line for each paid shift.
return [
    // day: the day that `desk` and `van` (shifts taken) belong to. seq goes up with everything that is done, so that a press counts once.
    // shift: what they are in the middle of, or have just come off. memo: the sheet, the crew, who has told them what. JSON, all of it
    "CREATE TABLE IF NOT EXISTS `v4_control` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` DATE NOT NULL,
        `desk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `van` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `seq` INT UNSIGNED NOT NULL DEFAULT 0,
        `points` INT UNSIGNED NOT NULL DEFAULT 0,
        `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `desks` INT UNSIGNED NOT NULL DEFAULT 0,
        `vans` INT UNSIGNED NOT NULL DEFAULT 0,
        `clean_desk` INT UNSIGNED NOT NULL DEFAULT 0,
        `clean_van` INT UNSIGNED NOT NULL DEFAULT 0,
        `earned` BIGINT NOT NULL DEFAULT 0,
        `shift` MEDIUMTEXT NOT NULL,
        `memo` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_control_log` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `kind` VARCHAR(6) NOT NULL,
        `what` VARCHAR(12) NOT NULL,
        `score` TINYINT UNSIGNED NOT NULL,
        `pay` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        KEY `theirs` (`userid`, `id`),
        KEY `lately` (`at`, `kind`, `userid`, `score`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
