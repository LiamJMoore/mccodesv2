<?php
// Work the Hall gives out to residents' companies, straight or bent (engine/mods/BigMoneyHall.php)
return [
'CREATE TABLE IF NOT EXISTS `v4_big_contracts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `work` TINYINT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    `state` ENUM(\'open\',\'done\',\'off\') NOT NULL DEFAULT \'open\',
    `bent` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `firm` INT UNSIGNED NOT NULL DEFAULT 0,
    `name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `loser` VARCHAR(80) NOT NULL DEFAULT \'\',
    `gang` INT NOT NULL DEFAULT 0,
    `gang_name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `price` INT UNSIGNED NOT NULL DEFAULT 0,
    `cut` INT UNSIGNED NOT NULL DEFAULT 0,
    KEY `due` (`state`, `due`),
    KEY `in_city` (`city`, `at`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
