<?php
// Getting one of the long-stay prisoners out of Blackmoor: the plan and the night (v4_springs), and who is in on it (engine/mods/YardSpring.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_springs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `by_id` INT NOT NULL,
    `who` VARCHAR(12) NOT NULL,
    `way` VARCHAR(6) NOT NULL,
    `state` VARCHAR(6) NOT NULL DEFAULT 'plan',
    `made` INT UNSIGNED NOT NULL,
    `night` INT UNSIGNED NOT NULL,
    `ready` VARCHAR(120) NOT NULL DEFAULT '',
    `talk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `turn` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `trouble` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `spare` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `log` TEXT NULL,
    `ending` VARCHAR(8) NOT NULL DEFAULT '',
    `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `put_off` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `closed` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `state` (`state`, `night`),
    KEY `by_id` (`by_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_spring_crew` (
    `spring` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `part` VARCHAR(6) NOT NULL DEFAULT '',
    `next_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `errands` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`spring`, `userid`),
    KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
