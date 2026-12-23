<?php
// Halls full of machines (engine/mods/Lab.php). `till` may be owed (under nothing: the lights are off until it is paid); `day` is the last day closed,
// `seen` the last day its owner looked in; `racks` is {generation: [how many, how worn in hundredths, on]}; `night`, `lead` and `sales` are the
// people, by number, 0 for nobody; `kw` is what it draws, for the city's meter; `diary` the last days' books; `ver` goes up with every change
return [
'CREATE TABLE IF NOT EXISTS `v4_labs` (
    `userid` INT NOT NULL PRIMARY KEY,
    `city` INT NOT NULL,
    `place` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `cool` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `till` BIGINT NOT NULL DEFAULT 0,
    `day` INT UNSIGNED NOT NULL,
    `seen` INT UNSIGNED NOT NULL,
    `opened` INT UNSIGNED NOT NULL,
    `night` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `lead` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `sales` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `kw` INT UNSIGNED NOT NULL DEFAULT 0,
    `racks` VARCHAR(600) NOT NULL DEFAULT "",
    `diary` TEXT NOT NULL,
    `ver` INT UNSIGNED NOT NULL DEFAULT 1,
    KEY `awake` (`seen`, `kw`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
// machines let by the day. One offer of one day can be taken once; `held` is what a customer who pays at the end owes so far
'CREATE TABLE IF NOT EXISTS `v4_lab_lets` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `day` INT UNSIGNED NOT NULL,
    `slot` TINYINT UNSIGNED NOT NULL,
    `who` VARCHAR(16) NOT NULL,
    `thrums` INT UNSIGNED NOT NULL,
    `rate` SMALLINT UNSIGNED NOT NULL,
    `days_left` TINYINT UNSIGNED NOT NULL,
    `held` BIGINT NOT NULL DEFAULT 0,
    UNIQUE KEY `offer` (`userid`, `day`, `slot`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
