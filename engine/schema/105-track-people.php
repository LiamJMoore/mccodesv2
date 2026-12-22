<?php
// LMCodes: what the races remember about people (the stewards' file, the silks), crooked jobs under way, and what was won for good.
$has = fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
$has('engine_track_due', '0'), $has('engine_track_day', ''), $has('engine_track_said', ''), $has('engine_track_key', bin2hex(random_bytes(16))),
"CREATE TABLE IF NOT EXISTS `v4_track_people` (
  `userid` INT NOT NULL PRIMARY KEY,
  `silks` VARCHAR(20) NOT NULL DEFAULT '',
  `file` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `file_at` INT UNSIGNED NOT NULL DEFAULT 0,
  `warned` INT UNSIGNED NOT NULL DEFAULT 0,
  `nobbled` DATE NOT NULL DEFAULT '2000-01-01',
  `ringer` INT UNSIGNED NOT NULL DEFAULT 0,
  `fed` DATE NOT NULL DEFAULT '2000-01-01'
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_track_plots` (
  `race` INT UNSIGNED NOT NULL,
  `kind` VARCHAR(6) NOT NULL,
  `userid` INT NOT NULL,
  `horse` INT UNSIGNED NOT NULL,
  `who` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `at` INT UNSIGNED NOT NULL,
  `state` VARCHAR(6) NOT NULL DEFAULT 'on',
  PRIMARY KEY (`race`, `kind`, `userid`),
  KEY `player` (`userid`, `kind`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_track_cups` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `race` INT UNSIGNED NOT NULL,
  `horse` INT UNSIGNED NOT NULL,
  `owner` INT NOT NULL DEFAULT 0,
  `jockey` TINYINT UNSIGNED NOT NULL,
  `name` VARCHAR(60) NOT NULL,
  `class` TINYINT UNSIGNED NOT NULL,
  `city` INT NOT NULL,
  `yr` SMALLINT UNSIGNED NOT NULL,
  `at` INT UNSIGNED NOT NULL,
  `by_text` VARCHAR(80) NOT NULL DEFAULT '',
  UNIQUE KEY `race` (`race`),
  KEY `class` (`class`, `id`),
  KEY `owner` (`owner`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
