<?php
// The Port: calls that ships make, the containers on them, shares in those, what each player knows, and what they own.
return [
    // one visit of one ship to one port. `cycle` is the visit's number in the ship's timetable (engine/mods/Port.php), so it can only be made once
    "CREATE TABLE IF NOT EXISTS `v4_port_calls` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `ship` TINYINT UNSIGNED NOT NULL,
        `cycle` INT UNSIGNED NOT NULL,
        `city` INT NOT NULL,
        `next_city` INT NOT NULL,
        `eta` INT UNSIGNED NOT NULL,
        `leaves` INT UNSIGNED NOT NULL,
        `lands` INT UNSIGNED NOT NULL,
        `state` ENUM('due','in','gone','done') NOT NULL DEFAULT 'due',
        `deck` TINYINT UNSIGNED NOT NULL DEFAULT 3,
        `room` SMALLINT UNSIGNED NOT NULL DEFAULT 120,
        `opens` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `pilot` INT NOT NULL DEFAULT 0,
        `tipster` INT NOT NULL DEFAULT 0,
        UNIQUE KEY `once` (`ship`, `cycle`),
        KEY `board` (`city`, `leaves`),
        KEY `coming` (`state`, `eta`),
        KEY `going` (`state`, `leaves`),
        KEY `landing` (`state`, `lands`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_boxes` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `call_id` INT UNSIGNED NOT NULL,
        `slot` TINYINT UNSIGNED NOT NULL,
        `kind` ENUM('goods','contra','odd') NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `paper` VARCHAR(16) NOT NULL,
        `firm` TINYINT UNSIGNED NOT NULL,
        `crew` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `sign_a` VARCHAR(12) NOT NULL,
        `sign_b` VARCHAR(12) NOT NULL,
        `loads` TINYINT UNSIGNED NOT NULL,
        `shares` TINYINT UNSIGNED NOT NULL,
        `state` ENUM('aboard','seized','lost','landed') NOT NULL DEFAULT 'aboard',
        `paid` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `place` (`call_id`, `slot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_shares` (
        `box` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `n` TINYINT UNSIGNED NOT NULL,
        `cost` INT UNSIGNED NOT NULL,
        `state` ENUM('held','due','paid') NOT NULL DEFAULT 'held',
        `pays` INT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`box`, `userid`),
        KEY `mine` (`userid`, `state`),
        KEY `due` (`state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_known` (
        `userid` INT NOT NULL,
        `box` INT UNSIGNED NOT NULL,
        `bits` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `box`),
        KEY `old` (`box`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // goods and cars a player has put on a ship
    "CREATE TABLE IF NOT EXISTS `v4_port_sent` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `call_id` INT UNSIGNED NOT NULL,
        `kind` ENUM('goods','car','lot') NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `qty` SMALLINT UNSIGNED NOT NULL,
        `cost` INT UNSIGNED NOT NULL DEFAULT 0,
        `worth` INT UNSIGNED NOT NULL,
        `state` ENUM('held','due','paid') NOT NULL DEFAULT 'held',
        `pays` INT UNSIGNED NOT NULL DEFAULT 0,
        `fate` ENUM('','sold','seized','lost') NOT NULL DEFAULT '',
        `at` INT UNSIGNED NOT NULL,
        KEY `mine` (`userid`, `state`),
        KEY `aboard` (`call_id`),
        KEY `due` (`state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
