<?php
// Memberships that renew, the things a player has in hand, and how much a player lets themselves spend (engine/mods/Members.php).
// The days themselves stay in users.donatordays, where every older page looks; the tier is a line in v3_perks.
return ["CREATE TABLE IF NOT EXISTS `v4_subs` (
    `sub` VARCHAR(120) NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL,
    `order_id` INT NOT NULL,
    `tier` TINYINT NOT NULL,
    `pence` INT NOT NULL,
    `currency` CHAR(3) NOT NULL,
    `state` ENUM('active','late','ended') NOT NULL DEFAULT 'active',
    `stopping` TINYINT NOT NULL DEFAULT 0,
    `period_end` INT UNSIGNED NOT NULL DEFAULT 0,
    `event_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `reminded` INT UNSIGNED NOT NULL DEFAULT 0,
    `started` INT UNSIGNED NOT NULL,
    KEY `userid` (`userid`, `state`),
    KEY `due` (`state`, `period_end`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_tokens` (
    `userid` INT NOT NULL,
    `kind` ENUM('refill','hours') NOT NULL,
    `n` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `kind`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_spend_limits` (
    `userid` INT NOT NULL PRIMARY KEY,
    `pence` INT NULL,
    `next_pence` INT NULL,
    `next_at` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_first_buys` (
    `userid` INT NOT NULL PRIMARY KEY,
    `order_id` INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
