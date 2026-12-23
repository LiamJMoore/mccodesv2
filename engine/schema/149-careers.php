<?php
// Careers (engine/mods/Careers.php): what sort of work a job is, and how each player stands in theirs.
return [
    // '' is worked out from the job's name and ranks, so a job staff wrote years ago has a trade without anybody touching it
    "ALTER TABLE `jobs` ADD COLUMN `jTRADE` VARCHAR(8) NOT NULL DEFAULT ''",
    // `job` and `post` are the job and rank this row is about; if users says otherwise the row starts again. Days are counted from 1970.
    // `seen` is the last day they turned up (or were taken on), `shift_day` the last day they began a shift, `asked` the last day they asked to go up.
    // `perk` is what the trade they are in lends them (0 to 2); `left_*` the trade they were in before, which goes on lending half
    "CREATE TABLE IF NOT EXISTS `v4_career` (
        `userid` INT NOT NULL PRIMARY KEY,
        `job` INT NOT NULL DEFAULT 0,
        `post` INT NOT NULL DEFAULT 0,
        `trade` VARCHAR(8) NOT NULL DEFAULT '',
        `perk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `left_trade` VARCHAR(8) NOT NULL DEFAULT '',
        `left_perk` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `standing` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `here` INT UNSIGNED NOT NULL DEFAULT 0,
        `total` INT UNSIGNED NOT NULL DEFAULT 0,
        `seen` INT UNSIGNED NOT NULL DEFAULT 0,
        `shift_day` INT UNSIGNED NOT NULL DEFAULT 0,
        `asked` INT UNSIGNED NOT NULL DEFAULT 0,
        `barred` INT NOT NULL DEFAULT 0,
        `barred_till` INT UNSIGNED NOT NULL DEFAULT 0,
        `shift` VARCHAR(600) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the highest rung reached at each firm: it lets them back in one rung below it
    "CREATE TABLE IF NOT EXISTS `v4_career_known` (
        `userid` INT NOT NULL,
        `job` INT NOT NULL,
        `best` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shifts` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `job`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
