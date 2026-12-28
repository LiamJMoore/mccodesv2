<?php
// The Twelve and money for their cities (engine/mods/CityAsks.php). `what`: city (for the fund, from Old Man Harrow), own (for their own business, from him) or put (their own, into the fund: `given` at once, nobody is asked).
// `state`: 0 it is in front of him, 1 he gave (`given`), 2 he did not, 3 nobody answered in time
return [
"CREATE TABLE IF NOT EXISTS `v4_city_asks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `who` INT NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `what` VARCHAR(8) NOT NULL,
    `amount` BIGINT NOT NULL,
    `given` BIGINT NOT NULL DEFAULT 0,
    `line` VARCHAR(200) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL,
    `done` INT UNSIGNED NOT NULL DEFAULT 0,
    `state` TINYINT NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    KEY `who` (`who`, `what`, `at`),
    KEY `state` (`state`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`) SELECT 'engine_city_asks', '0' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_city_asks')",
];
