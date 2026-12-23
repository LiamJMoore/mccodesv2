<?php
// The library: every thesis that has been handed in. The title is put together from choices, never typed
return ["CREATE TABLE IF NOT EXISTS `v4_theses` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY, `userid` INT NOT NULL, `degree` VARCHAR(10) NOT NULL, `title` VARCHAR(200) NOT NULL, `by_way` VARCHAR(160) NOT NULL DEFAULT '',
    `at` INT UNSIGNED NOT NULL, `readers` INT UNSIGNED NOT NULL DEFAULT 0, KEY `theirs` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
