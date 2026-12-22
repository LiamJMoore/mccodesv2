<?php
// LMCodes: the weather itself is worked out, not stored (engine/mods/Weather.php). What is kept: a secret so that nobody
// can work out next week from the source, the switch for staff ('' runs, 'off' stops it, 'fog:1790000000' holds one kind
// everywhere until then), what the Wire has been told, which cities there are; the calls players make at the station and
// what they did in rare weather; the city a player's heat last cooled in; and the hours a crime can be done.
$has = fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return [
$has('engine_weather', ''), $has('engine_weather_key', bin2hex(random_bytes(16))), $has('engine_weather_said', ''),
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_weather_cities', COALESCE((SELECT GROUP_CONCAT(`cityid` ORDER BY `cityid`) FROM `cities`), ''), 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_weather_cities')",
"CREATE TABLE IF NOT EXISTS `v4_weather_eyes` (
  `userid` INT NOT NULL PRIMARY KEY,
  `points` INT UNSIGNED NOT NULL DEFAULT 0,
  `made` INT UNSIGNED NOT NULL DEFAULT 0,
  `came_true` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_weather_calls` (
  `userid` INT NOT NULL,
  `day` DATE NOT NULL,
  `city` INT NOT NULL,
  `sky` VARCHAR(12) NOT NULL,
  `points` TINYINT UNSIGNED NOT NULL,
  `state` ENUM('open','right','wrong') NOT NULL DEFAULT 'open',
  `was` VARCHAR(12) NOT NULL DEFAULT '',
  `paid` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`, `day`),
  KEY `open` (`state`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_weather_deeds` (
  `userid` INT NOT NULL,
  `event` VARCHAR(40) NOT NULL,
  `kind` VARCHAR(12) NOT NULL,
  `city` INT NOT NULL,
  `way` CHAR(1) NOT NULL,
  `ok` TINYINT NOT NULL DEFAULT 0,
  `money` INT NOT NULL DEFAULT 0,
  `base` INT NOT NULL DEFAULT 0,
  `at` INT UNSIGNED NOT NULL,
  `due` INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`userid`, `event`),
  KEY `event` (`event`),
  KEY `due` (`due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
'ALTER TABLE `v4_heat` ADD COLUMN IF NOT EXISTS `city` INT NOT NULL DEFAULT 0',
'ALTER TABLE `crimes` ADD COLUMN IF NOT EXISTS `crimeHOURS` VARCHAR(5) NULL DEFAULT NULL',       // null: as MCC_WEATHER_HOURS has it; '' any time, 'dark' or 'light'
];
