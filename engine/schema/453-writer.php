<?php
// The outside writer (engine/mods/Writer.php): every request made to it, what it cost in millionths of a dollar, and how it went. Off until the owner turns it on
return [
"CREATE TABLE IF NOT EXISTS `v4_writer_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL,
    `job` VARCHAR(16) NOT NULL,
    `ref` VARCHAR(20) NOT NULL DEFAULT '',
    `model` VARCHAR(40) NOT NULL,
    `took` INT UNSIGNED NOT NULL DEFAULT 0,
    `gave` INT UNSIGNED NOT NULL DEFAULT 0,
    `cost` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` VARCHAR(8) NOT NULL DEFAULT 'open',
    `note` VARCHAR(120) NOT NULL DEFAULT '',
    KEY `at` (`at`),
    KEY `ref` (`job`, `ref`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'writer_paper', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'writer_paper')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'writer_cap', '5', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'writer_cap')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'writer_model', 'claude-opus-5-6', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'writer_model')",
];
