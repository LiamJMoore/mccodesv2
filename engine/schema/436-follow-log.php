<?php
// What became of whoever is followed: one line for each thing that happened to them, however many follow (engine/mods/Follow.php, follow_gather())
return [
'CREATE TABLE IF NOT EXISTS `v4_follow_log` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `kind` CHAR(1) NOT NULL,
    `target` INT NOT NULL,
    `src` CHAR(1) NOT NULL,
    `ref` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `text` VARCHAR(255) NOT NULL,
    UNIQUE KEY `once` (`kind`, `target`, `src`, `ref`),
    KEY `of` (`kind`, `target`, `id`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
