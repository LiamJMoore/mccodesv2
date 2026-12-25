<?php
// The Twelve (engine/mods/Cast.php): characters a machine plays, by the players' rules. Who they are and where they have got to, what they did, and what they wrote about it.
// Off until the owner turns them on, and nobody moves in before that
return [
// state: coming (no account yet), here, paused, or away. due: when it is their turn (or their train). page, things, page_text: what they are looking at, and what is numbered on it.
// day, moves, letters, fights: today's count. sitting: moves left in this sitting. what, came: the last move and what came of it. why: what went wrong last, '' if nothing. sid: their own session, told to nobody
"CREATE TABLE IF NOT EXISTS `v4_cast` (
    `key` VARCHAR(12) NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT 'coming',
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL DEFAULT 0,
    `notes` TEXT NOT NULL,
    `url` VARCHAR(255) NOT NULL DEFAULT '',
    `things` MEDIUMTEXT NOT NULL,
    `page_text` MEDIUMTEXT NOT NULL,
    `day` DATE NOT NULL DEFAULT '2000-01-01',
    `moves` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `letters` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `fights` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `sitting` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `last` INT UNSIGNED NOT NULL DEFAULT 0,
    `what` VARCHAR(255) NOT NULL DEFAULT '',
    `came` VARCHAR(255) NOT NULL DEFAULT '',
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    `fails` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `sid` VARCHAR(64) NOT NULL DEFAULT '',
    `marks` TEXT NOT NULL,
    KEY `turn` (`state`, `due`),
    KEY `who` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// kind: '' for an ordinary move, or letter, fight and so on, with whom it was about in `who`: the day's limits are counted from these
"CREATE TABLE IF NOT EXISTS `v4_cast_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(12) NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(10) NOT NULL DEFAULT '',
    `who` INT NOT NULL DEFAULT 0,
    `page` VARCHAR(255) NOT NULL DEFAULT '',
    `what` VARCHAR(255) NOT NULL DEFAULT '',
    `came` VARCHAR(255) NOT NULL DEFAULT '',
    `ok` TINYINT NOT NULL DEFAULT 1,
    KEY `theirs` (`key`, `at`),
    KEY `kinds` (`key`, `kind`, `at`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_cast_diary` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `key` VARCHAR(12) NOT NULL,
    `day` DATE NOT NULL,
    `at` INT UNSIGNED NOT NULL DEFAULT 0,
    `text` TEXT NOT NULL,
    `struck` TINYINT NOT NULL DEFAULT 0,
    UNIQUE KEY `once` (`key`, `day`),
    KEY `latest` (`struck`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// each purse is added up on its own, before every request (writer_spent())
'ALTER TABLE `v4_writer_log` ADD INDEX `purse` (`job`, `at`, `cost`)',
...array_map(fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')",
    ['cast_on', 'cast_cap', 'cast_ids', 'cast_hold', 'cast_hold_why', 'cast_fails', 'cast_round_at'], ['0', '15', '', '0', '', '0', '0']),
];
