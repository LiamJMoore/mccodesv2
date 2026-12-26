<?php
// The book of the relief fund: every dollar that went in, and every dollar that went out. They add up to `fund` in v4_act (act_fund(), engine/mods/Acts.php)
return [
'CREATE TABLE IF NOT EXISTS `v4_act_money` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `act` INT UNSIGNED NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `way` VARCHAR(8) NOT NULL,
    `amount` BIGINT NOT NULL,
    `who` INT NOT NULL DEFAULT 0,
    `city` INT NOT NULL DEFAULT 0,
    `note` VARCHAR(160) NOT NULL DEFAULT \'\',
    PRIMARY KEY (`id`),
    KEY `book` (`act`, `id`),
    KEY `sort` (`act`, `way`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
