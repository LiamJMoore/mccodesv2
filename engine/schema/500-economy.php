<?php
// The real economy (engine/mods/Economy.php): what it costs to live in each city, who is out of work, and the Reserve, which an administrator runs. Residents and their companies only: no player is charged for any of it
return [
// the Reserve, one row. rate: what it charges now, in tenths of a percent a year's day; want: where it is on its way to, half a point a day. calm: the people's trust in money, 0-100. printed, burnt: ever
"CREATE TABLE IF NOT EXISTS `v4_econ` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `rate` SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    `want` SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    `want_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `calm` SMALLINT UNSIGNED NOT NULL DEFAULT 70,
    `anchor` BIGINT NOT NULL DEFAULT 0,
    `printed` BIGINT NOT NULL DEFAULT 0,
    `burnt` BIGINT NOT NULL DEFAULT 0,
    `day` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_econ` (`id`) VALUES (1)",
// one row a city and a day; city 0 is all of them together. Prices are thousandths of the usual (1000). cost: the four together, as people buy them; wage: what a day's work fetches, the same way.
// folk: residents living there; able: those of them who want a day's work on a payroll; jobs: those who have one; came, went: moved for work that day; homes: how many there is room for
// money: what they and their companies have between them. trade: how companies there do; short: the good that is shortest, with why in words
"CREATE TABLE IF NOT EXISTS `v4_econ_days` (
    `city` INT NOT NULL,
    `day` INT UNSIGNED NOT NULL,
    `bread` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `rent` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `fuel` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `medicine` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `cost` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `wage` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `trade` SMALLINT UNSIGNED NOT NULL DEFAULT 1000,
    `folk` INT UNSIGNED NOT NULL DEFAULT 0,
    `able` INT UNSIGNED NOT NULL DEFAULT 0,
    `jobs` INT UNSIGNED NOT NULL DEFAULT 0,
    `came` INT UNSIGNED NOT NULL DEFAULT 0,
    `went` INT UNSIGNED NOT NULL DEFAULT 0,
    `homes` INT UNSIGNED NOT NULL DEFAULT 0,
    `building` INT UNSIGNED NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `strikes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `rate` SMALLINT UNSIGNED NOT NULL DEFAULT 50,
    `st` TEXT NOT NULL,
    PRIMARY KEY (`city`, `day`),
    KEY `day` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what the Reserve has been told to do, for staff only. amount: money, or a percentage, by lever; done: how much of it has been done; from, until: days; bill: what it is reckoned to cost, in words
"CREATE TABLE IF NOT EXISTS `v4_econ_acts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `lever` VARCHAR(12) NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `what` VARCHAR(16) NOT NULL DEFAULT '',
    `amount` BIGINT NOT NULL DEFAULT 0,
    `done` BIGINT NOT NULL DEFAULT 0,
    `from` INT UNSIGNED NOT NULL DEFAULT 0,
    `until` INT UNSIGNED NOT NULL DEFAULT 0,
    `last` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    `bill` VARCHAR(255) NOT NULL DEFAULT '',
    `st` TEXT NOT NULL,
    KEY `on` (`state`, `lever`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the houses residents keep their savings with: which one is worked out from who they are (econ_bank_of()). health 0-100; state: open, shaky, run, failed. cut: thousandths depositors still have to lose, a part a day
"CREATE TABLE IF NOT EXISTS `v4_econ_banks` (
    `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
    `health` SMALLINT UNSIGNED NOT NULL DEFAULT 70,
    `state` VARCHAR(8) NOT NULL DEFAULT 'open',
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `deposits` BIGINT NOT NULL DEFAULT 0,
    `savers` INT UNSIGNED NOT NULL DEFAULT 0,
    `cut` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `lost` BIGINT NOT NULL DEFAULT 0,
    `rescued` SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_econ_banks` (`id`, `health`) VALUES (0, 82), (1, 74), (2, 66), (3, 71), (4, 58)",
"CREATE TABLE IF NOT EXISTS `v4_econ_strikes` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `kind` VARCHAR(12) NOT NULL,
    `from` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT 'on',
    `asked` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `got` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `firms` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `hands` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `on` (`state`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what anybody may read of it. Never who pressed a button
"CREATE TABLE IF NOT EXISTS `v4_econ_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `kind` VARCHAR(12) NOT NULL,
    `line` VARCHAR(255) NOT NULL,
    KEY `town` (`city`, `at`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
