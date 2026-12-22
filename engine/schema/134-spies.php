<?php
// Double agents: who is in whose gang for whom, what they passed on, the traces that left, and what the gang did about it
return [
// one row for each time somebody goes in. `live` is 1 while it lasts and NULL afterwards. home 0 is the stationer, who hires anybody.
// role `plain` is a resident who joined a players' gang with nothing to hide: the page treats them as it does the other kind
"CREATE TABLE IF NOT EXISTS `v4_spies` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `role` VARCHAR(5) NOT NULL DEFAULT 'spy',
    `home` INT NOT NULL DEFAULT 0,
    `handler` INT NOT NULL DEFAULT 0,
    `target` INT NOT NULL,
    `home_name` VARCHAR(255) NOT NULL DEFAULT '',
    `target_name` VARCHAR(255) NOT NULL DEFAULT '',
    `state` VARCHAR(5) NOT NULL DEFAULT 'asked',
    `how` VARCHAR(8) NOT NULL DEFAULT '',
    `asked` INT UNSIGNED NOT NULL,
    `went` INT UNSIGNED NOT NULL DEFAULT 0,
    `joined` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `level` INT NOT NULL DEFAULT 1,
    `purse` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `refund` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `pay` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `report_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `trace_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `talk_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `desk_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `days` INT NOT NULL DEFAULT 0,
    `rank` INT NOT NULL DEFAULT 0,
    `back` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `one` (`userid`, `live`),
    KEY `inside` (`target`, `live`),
    KEY `sent` (`home`, `live`),
    KEY `mine` (`userid`, `ended`),
    KEY `owed` (`refund`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// ref is the block or the treaty a report is about
"CREATE TABLE IF NOT EXISTS `v4_spy_reports` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `spy` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `points` TINYINT UNSIGNED NOT NULL,
    `ref` INT NOT NULL DEFAULT 0,
    `text` VARCHAR(900) NOT NULL,
    KEY `of_spy` (`spy`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// fits: the members it was true of at that moment, the one who left it among them. `spy` is never shown to anybody
"CREATE TABLE IF NOT EXISTS `v4_spy_traces` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `spy` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `clue` VARCHAR(8) NOT NULL,
    `text` VARCHAR(600) NOT NULL,
    `fits` VARCHAR(1200) NOT NULL,
    KEY `of_gang` (`gang`, `at`),
    KEY `of_spy` (`spy`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// something a spy was told over a glass. story 0 is ordinary talk; any other was told to see where it turns up
"CREATE TABLE IF NOT EXISTS `v4_spy_told` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `spy` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `text` VARCHAR(200) NOT NULL,
    `story` INT UNSIGNED NOT NULL DEFAULT 0,
    `asked` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(5) NOT NULL DEFAULT 'new',
    KEY `of_spy` (`spy`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one story in three versions, and who was told which
"CREATE TABLE IF NOT EXISTS `v4_spy_stories` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `until` INT UNSIGNED NOT NULL,
    `bait` VARCHAR(8) NOT NULL,
    `told` TEXT NOT NULL,
    `back` TINYINT NOT NULL DEFAULT -1,
    `back_at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `of_gang` (`gang`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_spy_hearings` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `accused` INT NOT NULL,
    `name` VARCHAR(80) NOT NULL,
    `caller` INT NOT NULL,
    `caller_name` VARCHAR(80) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `ends` INT UNSIGNED NOT NULL,
    `sentence` VARCHAR(5) NOT NULL,
    `answer` VARCHAR(5) NOT NULL DEFAULT '',
    `state` VARCHAR(6) NOT NULL DEFAULT 'on',
    `yes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `no` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `sum` INT UNSIGNED NOT NULL DEFAULT 0,
    `sent_by` VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY `one` (`gang`, `live`),
    KEY `of_gang` (`gang`, `at`),
    KEY `person` (`accused`, `at`),
    KEY `due` (`live`, `ends`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_spy_votes` (
    `hearing` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `guilty` TINYINT NOT NULL,
    PRIMARY KEY (`hearing`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_spies_due', '0', 'int' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_spies_due')",
];
