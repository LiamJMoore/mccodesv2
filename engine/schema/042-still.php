<?php
return [
    // one cellar a player. `heat` is attention in hundredths of a point as it stood at `heat_at`; it fades from there
    'CREATE TABLE IF NOT EXISTS `v4_cellars` (
        `userid` INT NOT NULL PRIMARY KEY,
        `city` INT NOT NULL,
        `paid_until` INT UNSIGNED NOT NULL,
        `heat` INT UNSIGNED NOT NULL DEFAULT 0,
        `heat_at` INT UNSIGNED NOT NULL,
        `low_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `checked` INT UNSIGNED NOT NULL,
        `bribed` CHAR(10) NOT NULL DEFAULT \'\',
        `racks` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `wall` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `door` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `cool` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `opened` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // `peak` is when this very barrel is at its best, in seconds after `laid`; `top` is what it is worth then
    'CREATE TABLE IF NOT EXISTS `v4_barrels` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `state` ENUM(\'ageing\',\'bottled\',\'sold\',\'seized\') NOT NULL DEFAULT \'ageing\',
        `grain` VARCHAR(8) NOT NULL,
        `cask` VARCHAR(8) NOT NULL,
        `proof` VARCHAR(8) NOT NULL,
        `laid` INT UNSIGNED NOT NULL,
        `peak` INT UNSIGNED NOT NULL,
        `top` INT UNSIGNED NOT NULL,
        `cost` INT UNSIGNED NOT NULL,
        `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `done_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `city` INT NOT NULL DEFAULT 0,
        `got` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `mine` (`userid`, `state`, `done_at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
