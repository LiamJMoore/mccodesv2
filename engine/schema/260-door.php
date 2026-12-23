<?php
// A way back in (engine/mods/Door.php): recovery codes and links as fingerprints only, tries, and what people who are locked out have written to staff
$setting = fn (string $name): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
// goes up by one when a password changes: a login from before it is over
"ALTER TABLE `users` ADD COLUMN `door_no` INT NOT NULL DEFAULT 0",
"CREATE TABLE IF NOT EXISTS `v4_door_codes` (
    `userid` INT NOT NULL PRIMARY KEY,
    `hash` CHAR(64) NOT NULL DEFAULT '',
    `made` INT NOT NULL DEFAULT 0,
    `told` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one row for each account, so a new link cannot help but end the old one
"CREATE TABLE IF NOT EXISTS `v4_door_links` (
    `userid` INT NOT NULL PRIMARY KEY,
    `hash` CHAR(64) NOT NULL,
    `how` VARCHAR(5) NOT NULL,
    `by` INT NOT NULL DEFAULT 0,
    `ask` INT NOT NULL DEFAULT 0,
    `at` INT NOT NULL,
    `until` INT NOT NULL,
    UNIQUE KEY `by_hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_door_tries` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `who` CHAR(32) NOT NULL,
    `at` INT NOT NULL,
    KEY `counted` (`who`, `at`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `mail`, `mark` and `addr` are fingerprints to compare with the account's own; the address itself is not kept
"CREATE TABLE IF NOT EXISTS `v4_door_asks` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slip` CHAR(64) NOT NULL,
    `name` VARCHAR(400) NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `told` TEXT NOT NULL,
    `mail` CHAR(32) NOT NULL DEFAULT '',
    `mark` CHAR(32) NOT NULL DEFAULT '',
    `addr` CHAR(32) NOT NULL DEFAULT '',
    `at` INT NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'waiting',
    `by` INT NOT NULL DEFAULT 0,
    `decided` INT NOT NULL DEFAULT 0,
    `say` VARCHAR(1200) NOT NULL DEFAULT '',
    `denied` INT NOT NULL DEFAULT 0,
    UNIQUE KEY `by_slip` (`slip`),
    KEY `by_state` (`state`, `at`),
    KEY `about` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
$setting('door_mail'), $setting('door_mail_url'), $setting('door_mail_last')];
