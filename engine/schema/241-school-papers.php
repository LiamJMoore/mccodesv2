<?php
// One course, one player: lessons they came to, the notes they have, and the best they have done in the examination. `paid` is the grade whose extra has been given
return ["CREATE TABLE IF NOT EXISTS `v4_school_papers` (
    `userid` INT NOT NULL, `course` INT NOT NULL, `lessons` SMALLINT UNSIGNED NOT NULL DEFAULT 0, `notes` TINYINT UNSIGNED NOT NULL DEFAULT 0, `last_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `mark` TINYINT UNSIGNED NOT NULL DEFAULT 0, `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0, `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0, `sat` INT UNSIGNED NOT NULL DEFAULT 0,
    `tries` SMALLINT UNSIGNED NOT NULL DEFAULT 0, `caught` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `course`), KEY `room` (`course`, `last_day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
