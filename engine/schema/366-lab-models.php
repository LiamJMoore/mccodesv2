<?php
// The models trained in them. `state`: training, claimed (somebody wants paying for what it learnt from), shelf, hired, gone. `done` is what it has
// learnt so far and what it is worth in the end, in rack-days times ten; `made` the day it was finished, from which it goes stale; `up` what a cup adds to its fee, until a day.
// v4_lab_clients is what each client remembers of a player: days worked well, mistakes, and until when they would rather not
return [
'CREATE TABLE IF NOT EXISTS `v4_lab_models` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `name` VARCHAR(24) NOT NULL,
    `trade` VARCHAR(8) NOT NULL,
    `source` VARCHAR(8) NOT NULL,
    `manner` VARCHAR(8) NOT NULL,
    `state` VARCHAR(8) NOT NULL,
    `thrums` INT UNSIGNED NOT NULL DEFAULT 0,
    `term` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `days_left` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    `skill` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `seed` INT UNSIGNED NOT NULL DEFAULT 0,
    `habits` VARCHAR(80) NOT NULL DEFAULT "",
    `ask` VARCHAR(16) NOT NULL DEFAULT "",
    `made` INT UNSIGNED NOT NULL DEFAULT 0,
    `client` VARCHAR(16) NOT NULL DEFAULT "",
    `fee` INT UNSIGNED NOT NULL DEFAULT 0,
    `strikes` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `slips` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `earned` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `claim` INT UNSIGNED NOT NULL DEFAULT 0,
    `cups` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `up` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `up_until` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `mine` (`userid`, `state`),
    KEY `bench` (`state`, `made`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_lab_clients` (
    `userid` INT NOT NULL,
    `client` VARCHAR(16) NOT NULL,
    `days` INT UNSIGNED NOT NULL DEFAULT 0,
    `slips` INT UNSIGNED NOT NULL DEFAULT 0,
    `sour` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `client`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
