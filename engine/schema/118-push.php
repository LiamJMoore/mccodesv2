<?php
// notifications on a player's phone (engine/mods/Push.php): the server's keys, the phones, and what each player asked to hear
return [
    // one row, made by the server the first time a player asks. Lose it and every phone has to be asked again
    "CREATE TABLE IF NOT EXISTS `v4_push_keys` (
        `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        `public` VARCHAR(100) NOT NULL,
        `private` TEXT NOT NULL,
        `contact` VARCHAR(190) NOT NULL DEFAULT '',
        `made` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_push_devices` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `mark` CHAR(64) NOT NULL,
        `endpoint` VARCHAR(600) NOT NULL,
        `p256dh` VARCHAR(100) NOT NULL,
        `auth` VARCHAR(40) NOT NULL,
        `name` VARCHAR(40) NOT NULL DEFAULT '',
        `made` INT UNSIGNED NOT NULL,
        `last_ok` INT UNSIGNED NOT NULL DEFAULT 0,
        `tested` INT UNSIGNED NOT NULL DEFAULT 0,
        `fails` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        UNIQUE KEY `one` (`mark`),
        KEY `of` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `last_event` and `last_mail` are the newest the player has been told of; `clocks` is what they were waiting for when they left
    "CREATE TABLE IF NOT EXISTS `v4_push` (
        `userid` INT NOT NULL PRIMARY KEY,
        `kinds` VARCHAR(80) NOT NULL DEFAULT '',
        `quiet_from` TINYINT UNSIGNED NOT NULL DEFAULT 22,
        `quiet_to` TINYINT UNSIGNED NOT NULL DEFAULT 8,
        `zone` VARCHAR(48) NOT NULL DEFAULT 'UTC',
        `per_day` TINYINT UNSIGNED NOT NULL DEFAULT 3,
        `day` CHAR(10) NOT NULL DEFAULT '',
        `sent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `look_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `last_event` INT NOT NULL DEFAULT 0,
        `last_mail` INT NOT NULL DEFAULT 0,
        `clocks` TEXT NOT NULL,
        `clocks_for` INT UNSIGNED NOT NULL DEFAULT 0,
        `clock_at` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `due` (`look_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_push_due', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_push_due')",
];
