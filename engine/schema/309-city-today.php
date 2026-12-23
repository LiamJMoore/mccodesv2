<?php
// What is on in every city, gathered once and read by everybody for a few minutes (engine/mods/CityToday.php). One row.
return [
    "CREATE TABLE IF NOT EXISTS `v4_city_today` (
        `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        `at` INT UNSIGNED NOT NULL DEFAULT 0,
        `news` MEDIUMTEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT IGNORE INTO `v4_city_today` (`id`, `at`, `news`) VALUES (1, 0, '[]')",
];
