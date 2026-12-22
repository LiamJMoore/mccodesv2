<?php
// Asking after somebody with a price on their head, and what they can do about it.
return [
    "CREATE TABLE IF NOT EXISTS `v4_tracks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `hunter` INT NOT NULL,
        `target` INT NOT NULL,
        `day` DATE NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `cities` VARCHAR(80) NOT NULL,
        KEY `by_hunter` (`hunter`, `day`),
        KEY `by_target` (`target`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_covers` (
        `userid` INT NOT NULL PRIMARY KEY,
        `trail_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `trail_city` INT NOT NULL DEFAULT 0,
        `double_until` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
