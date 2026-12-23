<?php
// Investments that are over, for the page that made them (engine/mods/Invest.php)
return [
    "CREATE TABLE IF NOT EXISTS `v4_invest_past` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `amount` BIGINT NOT NULL,
        `interest` BIGINT NOT NULL DEFAULT 0,
        `rate` INT NOT NULL,
        `started` INT UNSIGNED NOT NULL,
        `matured` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL,
        KEY `theirs` (`userid`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
