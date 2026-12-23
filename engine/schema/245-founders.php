<?php
// The first hundred (engine/mods/Founders.php). `n` is never given twice; `worn` is whether they show it beside their name
return [
    "CREATE TABLE IF NOT EXISTS `v4_founders` (
        `n` SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `worn` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        UNIQUE KEY `one_each` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // when the days began (the first player's sign-up, or the wall itself in an older city), and how many numbers are gone, as 1798042369:12; and who wears which, as 1:4,2:9
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_founders', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_founders')",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_founders_worn', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_founders_worn')",
];
