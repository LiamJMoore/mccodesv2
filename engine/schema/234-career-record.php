<?php
// What is written about somebody when they leave a job, and what players at the same firm do for one another.
return [
    // one row for each job that ended. `ref` is what the last reference adds to their standing at the next firm; `how` is well, plain, cold, poached or sacked
    "CREATE TABLE IF NOT EXISTS `v4_career_record` (
        `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `job` INT NOT NULL,
        `firm` VARCHAR(255) NOT NULL DEFAULT '',
        `boss` VARCHAR(255) NOT NULL DEFAULT '',
        `trade` VARCHAR(8) NOT NULL DEFAULT '',
        `way` CHAR(1) NOT NULL DEFAULT '',
        `post` VARCHAR(255) NOT NULL DEFAULT '',
        `at` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `of` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shifts` INT UNSIGNED NOT NULL DEFAULT 0,
        `from_day` INT UNSIGNED NOT NULL DEFAULT 0,
        `to_day` INT UNSIGNED NOT NULL DEFAULT 0,
        `how` VARCHAR(8) NOT NULL DEFAULT '',
        `said` VARCHAR(255) NOT NULL DEFAULT '',
        `ref` TINYINT NOT NULL DEFAULT 0,
        KEY `whose` (`userid`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // 'with': a shift beside `mate`; 'word': a word put in for them. One of each a day, which the key sees to. `used` once it has counted
    "CREATE TABLE IF NOT EXISTS `v4_career_mates` (
        `day` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `kind` VARCHAR(4) NOT NULL,
        `mate` INT NOT NULL,
        `job` INT NOT NULL,
        `used` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`day`, `userid`, `kind`),
        KEY `for_whom` (`mate`, `kind`, `used`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
