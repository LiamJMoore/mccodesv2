<?php
declare(strict_types=1);
/**
 * What is still to be done of a day's jobs (crons/CronHandler.php): wages, interest, members. A host may stop PHP half way
 * through them, and whatever has a row here is taken up again where it was left, by the next page or clock.php.
 *   n       days it is for          day          the day it fell due, as career_day() counts them
 *   part, upto   how far it has got: which of its updates, and the last player seen to
 *   due     not before this (the database's own clock), after it went wrong
 */
return [
    "CREATE TABLE IF NOT EXISTS `v4_cron_left` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `method` VARCHAR(40) NOT NULL,
        `n` INT NOT NULL,
        `day` INT NOT NULL DEFAULT 0,
        `part` TINYINT NOT NULL DEFAULT 0,
        `upto` INT NOT NULL DEFAULT 0,
        `tries` TINYINT NOT NULL DEFAULT 0,
        `due` INT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB",
];
