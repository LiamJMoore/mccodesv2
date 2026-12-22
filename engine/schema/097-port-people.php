<?php
// The Port, continued: each player's name down there, their shed and boat, the job they are on, wrecks, talk and grudges.
return [
    "CREATE TABLE IF NOT EXISTS `v4_port_me` (
        `userid` INT NOT NULL PRIMARY KEY,
        `customs` SMALLINT NOT NULL DEFAULT 0,
        `habits` TEXT NOT NULL,
        `day` CHAR(10) NOT NULL DEFAULT '',
        `jobs` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `tips` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shares` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `pilots` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `lifted` INT UNSIGNED NOT NULL DEFAULT 0,
        `runs` INT UNSIGNED NOT NULL DEFAULT 0,
        `caught` INT UNSIGNED NOT NULL DEFAULT 0,
        `earned` BIGINT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_shed` (
        `userid` INT NOT NULL,
        `city` INT NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `loads` SMALLINT UNSIGNED NOT NULL,
        `worth` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `city`, `what`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_boats` (
        `userid` INT NOT NULL PRIMARY KEY,
        `type` VARCHAR(8) NOT NULL,
        `name` VARCHAR(24) NOT NULL,
        `paint` VARCHAR(8) NOT NULL DEFAULT 'black',
        `hull` TINYINT UNSIGNED NOT NULL DEFAULT 100,
        `bought` INT UNSIGNED NOT NULL,
        `trips` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one job at a time: the row is the player's, and stays after the job so its end can be shown
    "CREATE TABLE IF NOT EXISTS `v4_port_jobs` (
        `userid` INT NOT NULL PRIMARY KEY,
        `serial` INT UNSIGNED NOT NULL DEFAULT 1,
        `kind` ENUM('lift','run','dive') NOT NULL,
        `ref` INT UNSIGNED NOT NULL,
        `city` INT NOT NULL,
        `state` ENUM('on','away','caught','left') NOT NULL DEFAULT 'on',
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `noise` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `loads` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `room` TINYINT UNSIGNED NOT NULL DEFAULT 2,
        `edge` TINYINT NOT NULL DEFAULT 0,
        `mate` INT UNSIGNED NOT NULL DEFAULT 0,
        `cargo` VARCHAR(255) NOT NULL DEFAULT '',
        `scenes` VARCHAR(255) NOT NULL,
        `log` TEXT NOT NULL,
        `touched` INT UNSIGNED NOT NULL,
        KEY `stale` (`state`, `touched`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_wrecks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `box` INT UNSIGNED NOT NULL,
        `city` INT NOT NULL,
        `ship` TINYINT UNSIGNED NOT NULL,
        `what` VARCHAR(16) NOT NULL,
        `loads` TINYINT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once` (`box`),
        KEY `here` (`city`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the talk on the quay: who (a player, or a crew of the harbour's own) did what
    "CREATE TABLE IF NOT EXISTS `v4_port_talk` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `city` INT NOT NULL,
        `userid` INT NOT NULL DEFAULT 0,
        `crew` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `text` VARCHAR(200) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        KEY `here` (`city`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_port_grudges` (
        `userid` INT NOT NULL,
        `crew` TINYINT UNSIGNED NOT NULL,
        `score` TINYINT NOT NULL DEFAULT 0,
        `due` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `crew`),
        KEY `due` (`due`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how wide awake a ship and a port are: ref is a ship's number, or 1000 plus a city's
    "CREATE TABLE IF NOT EXISTS `v4_port_wary` (
        `ref` INT UNSIGNED NOT NULL PRIMARY KEY,
        `points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_port_due', '0', 'int' FROM DUAL
      WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_port_due')",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_port_crews', '0', 'int' FROM DUAL
      WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_port_crews')",
];
