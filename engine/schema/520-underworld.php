<?php
// The underworld that thinks (engine/mods/Underworld.php). Everything in these is about gangs of residents and people who are not players: no player has a row or is named in one.
// v4_uw_gangs  the big gangs of theirs: how firmly the boss sits, who comes after, what they are armed with. `next`: when they think again
// v4_uw_plans  what each wants, for weeks. `slot` is the gang's number while it is on (one at a time), and empty after
// v4_uw_ties   what two gangs think of each other, `a` the lower number. `turn` is the one that means to go back on it, `turn_at` when
// v4_uw_tables an elder calls everybody to a table. `slot` as above: one at a time
// v4_uw_ears   residents who tell somebody what they hear: `kind` law (`for` is a detective) or gang (`for` is a gang)
// v4_uw_wings  who runs things in the cells
// v4_uw_cops   the bureau. None of them is a user
// v4_uw_cases  what the bureau has on a gang. `evidence` in a hundred; each piece in `st` has the line on the public record it came from
// v4_uw_log    the whole truth, for the owner's room. `open` 1 when the city was told
return [
"CREATE TABLE IF NOT EXISTS `v4_uw_gangs` (
    `gang` INT NOT NULL PRIMARY KEY,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `grip` TINYINT UNSIGNED NOT NULL DEFAULT 60,
    `boss` INT NOT NULL DEFAULT 0,
    `heir` INT NOT NULL DEFAULT 0,
    `arms` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `arms_until` INT UNSIGNED NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL,
    KEY `next` (`next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_plans` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` INT DEFAULT NULL,
    `gang` INT NOT NULL,
    `aim` VARCHAR(10) NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `target` INT NOT NULL DEFAULT 0,
    `trade` VARCHAR(16) NOT NULL DEFAULT '',
    `stage` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `score` SMALLINT NOT NULL DEFAULT 0,
    `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(10) NOT NULL DEFAULT '',
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `gang` (`gang`, `id`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_ties` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL DEFAULT 'cold',
    `trust` SMALLINT NOT NULL DEFAULT 0,
    `pact` INT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `turn` INT NOT NULL DEFAULT 0,
    `turn_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`a`, `b`),
    KEY `b` (`b`),
    KEY `turn` (`turn_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_tables` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` VARCHAR(8) DEFAULT NULL,
    `elder` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(10) NOT NULL DEFAULT '',
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `ended` (`ended`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_ears` (
    `userid` INT NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `kind` VARCHAR(4) NOT NULL DEFAULT 'law',
    `for` INT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `told` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `risk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `gang` (`gang`),
    KEY `for` (`kind`, `for`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_wings` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `name` VARCHAR(60) NOT NULL,
    `boss` INT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `heads` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_cops` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(60) NOT NULL,
    `rank` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `skill` TINYINT UNSIGNED NOT NULL DEFAULT 50,
    `nerve` TINYINT UNSIGNED NOT NULL DEFAULT 50,
    `city` INT NOT NULL DEFAULT 0,
    `bent` INT NOT NULL DEFAULT 0,
    `purse` BIGINT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `won` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `lost` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL,
    KEY `state` (`state`, `rank`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_cases` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `slot` INT DEFAULT NULL,
    `gang` INT NOT NULL,
    `name` VARCHAR(80) NOT NULL DEFAULT '',
    `cop` INT UNSIGNED NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `stage` VARCHAR(8) NOT NULL DEFAULT 'open',
    `evidence` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `began` INT UNSIGNED NOT NULL,
    `next` INT UNSIGNED NOT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `how` VARCHAR(10) NOT NULL DEFAULT '',
    `st` TEXT NOT NULL,
    UNIQUE KEY `slot` (`slot`),
    KEY `gang` (`gang`, `id`),
    KEY `next` (`ended`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `line` VARCHAR(255) NOT NULL,
    `open` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `other` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `who` INT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    KEY `at` (`at`),
    KEY `open` (`open`, `id`),
    KEY `gang` (`gang`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_uw_marks` (
    `key` VARCHAR(20) NOT NULL PRIMARY KEY,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `st` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
