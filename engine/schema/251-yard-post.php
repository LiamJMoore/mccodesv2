<?php
// Letters from people who got out, waiting for their day (engine/mods/YardSpring.php), and the moment that something at Blackmoor next falls due: 0 is never
return [
"CREATE TABLE IF NOT EXISTS `v4_yard_post` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `who` VARCHAR(12) NOT NULL,
    `due` INT UNSIGNED NOT NULL,
    KEY `due` (`due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_yard_due', '0', 'string' FROM (SELECT 1 AS `x`) AS `one` WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_yard_due')",
];
