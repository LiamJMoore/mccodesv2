<?php
// People who come back. `person` is their face and name, `about` the player or place it was to do with, `came_from` the visit before this one
return ['CREATE TABLE IF NOT EXISTS `v4_callers` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `scene` VARCHAR(24) NOT NULL,
    `face` INT NOT NULL,
    `person` VARCHAR(40) NOT NULL,
    `about` VARCHAR(60) NOT NULL DEFAULT \'\',
    `city` INT NOT NULL DEFAULT 0,
    `made` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `state` ENUM(\'waiting\', \'done\', \'gone\') NOT NULL DEFAULT \'waiting\',
    `choice` TINYINT NOT NULL DEFAULT -1,
    `worked` TINYINT NOT NULL DEFAULT 0,
    `came_from` INT NOT NULL DEFAULT 0,
    `done_at` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `waiting` (`userid`, `state`, `due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
