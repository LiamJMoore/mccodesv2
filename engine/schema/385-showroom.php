<?php
// The showroom (engine/mods/Showroom.php): what was fitted to a car sold there and what is still owed on it, number plates, what a
// customer is in the middle of (a test drive, an order round the back, the car they show people), the waiting list for the rarest, which
// weeks have been dealt with, and the Sunday meet
return [
    "CREATE TABLE IF NOT EXISTS `v4_showroom_cars` (
        `car` INT UNSIGNED NOT NULL PRIMARY KEY,
        `userid` INT NOT NULL,
        `source` VARCHAR(8) NOT NULL DEFAULT 'bought',
        `coat` VARCHAR(12) NOT NULL DEFAULT '',
        `wheels` VARCHAR(12) NOT NULL DEFAULT 'plain',
        `seats` VARCHAR(12) NOT NULL DEFAULT 'cloth',
        `extras` VARCHAR(80) NOT NULL DEFAULT '',
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `loan` INT UNSIGNED NOT NULL DEFAULT 0,
        `owed` INT UNSIGNED NOT NULL DEFAULT 0,
        `weekly` INT UNSIGNED NOT NULL DEFAULT 0,
        `due` INT UNSIGNED NOT NULL DEFAULT 0,
        `missed` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `whose` (`userid`),
        KEY `calls` (`due`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_plates` (
        `plate` VARCHAR(7) NOT NULL PRIMARY KEY,
        `seen` VARCHAR(7) NOT NULL,
        `userid` INT NOT NULL,
        `car` INT UNSIGNED NOT NULL DEFAULT 0,
        `paid` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one_of_each` (`seen`),
        KEY `whose` (`userid`),
        KEY `on_car` (`car`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_people` (
        `userid` INT NOT NULL PRIMARY KEY,
        `shown` INT UNSIGNED NOT NULL DEFAULT 0,
        `shut` INT UNSIGNED NOT NULL DEFAULT 0,
        `nods` INT UNSIGNED NOT NULL DEFAULT 0,
        `drive` VARCHAR(255) NOT NULL DEFAULT '',
        `gift` VARCHAR(40) NOT NULL DEFAULT '',
        `job` VARCHAR(16) NOT NULL DEFAULT '',
        `job_down` INT UNSIGNED NOT NULL DEFAULT 0,
        `job_tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `slate` VARCHAR(40) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_list` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `model` VARCHAR(16) NOT NULL,
        `down` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        `until` INT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one_place` (`userid`, `model`),
        KEY `turn` (`model`, `until`, `id`),
        KEY `lapses` (`until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_weeks` (
        `week` CHAR(8) NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `n` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`week`, `what`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_meet` (
        `week` CHAR(8) NOT NULL,
        `userid` INT NOT NULL,
        `car` INT UNSIGNED NOT NULL,
        `nods` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`week`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_showroom_nods` (
        `week` CHAR(8) NOT NULL,
        `from_user` INT NOT NULL,
        `to_user` INT NOT NULL,
        PRIMARY KEY (`week`, `from_user`, `to_user`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
