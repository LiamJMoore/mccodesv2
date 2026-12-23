<?php
// The Drafting Room, for people with no account (engine/mods/DraftsDare.php): a link to one job, and the nights of whoever opens it.
return [
// one link for each player and job. `named` and `invite` are what the sender agreed to: their name on the page, and their invitation if somebody signs up.
// `tries` and `beaten` count visitors, once each; `told_day` and `told_n` how many of them the sender has heard about today
"CREATE TABLE IF NOT EXISTS `v4_draft_dares` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `code` CHAR(20) CHARACTER SET latin1 COLLATE latin1_bin NOT NULL,
    `userid` INT NOT NULL,
    `design` INT UNSIGNED NOT NULL,
    `named` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `invite` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL,
    `tries` INT UNSIGNED NOT NULL DEFAULT 0,
    `beaten` INT UNSIGNED NOT NULL DEFAULT 0,
    `best` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `told_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `told_n` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `code` (`code`),
    UNIQUE KEY `once` (`userid`, `design`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// a visitor and one dare. `who` is a fingerprint of a random number in their cookie; `src` one of the address and the day together, to count by and nothing else.
// `userid` is set when they sign up. Rows are cleared two weeks after they were last used
"CREATE TABLE IF NOT EXISTS `v4_draft_guests` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `who` CHAR(32) NOT NULL,
    `dare` INT UNSIGNED NOT NULL,
    `design` INT UNSIGNED NOT NULL,
    `rev` INT UNSIGNED NOT NULL,
    `src` CHAR(32) NOT NULL DEFAULT '',
    `userid` INT NOT NULL DEFAULT 0,
    `no` INT UNSIGNED NOT NULL DEFAULT 1,
    `moves` VARCHAR(150) NOT NULL DEFAULT '',
    `state` VARCHAR(6) NOT NULL DEFAULT 'on',
    `known` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `traps` VARCHAR(150) NOT NULL DEFAULT '',
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `secs` INT UNSIGNED NOT NULL DEFAULT 0,
    `best_run` VARCHAR(150) NOT NULL DEFAULT '',
    `best_secs` INT UNSIGNED NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `one` (`who`, `dare`),
    KEY `src` (`src`),
    KEY `theirs` (`userid`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the picture of a job for link previews, painted once and again when what it shows has changed (`look`)
"CREATE TABLE IF NOT EXISTS `v4_draft_posters` (
    `design` INT UNSIGNED NOT NULL PRIMARY KEY,
    `look` CHAR(32) NOT NULL,
    `img` MEDIUMBLOB NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
