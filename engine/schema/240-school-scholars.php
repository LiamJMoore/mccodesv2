<?php
// The school (engine/mods/SchoolClass.php): what each player has made of it. `book` is their teachers, classmates, today's lesson and the examination they are sitting
return ["CREATE TABLE IF NOT EXISTS `v4_scholars` (
    `userid` INT NOT NULL PRIMARY KEY, `seq` INT UNSIGNED NOT NULL DEFAULT 0, `book` MEDIUMTEXT NOT NULL,
    `degree` VARCHAR(10) NOT NULL DEFAULT '', `taken` INT UNSIGNED NOT NULL DEFAULT 0,
    `firsts` SMALLINT UNSIGNED NOT NULL DEFAULT 0, `merits` SMALLINT UNSIGNED NOT NULL DEFAULT 0, `passes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `caught` SMALLINT UNSIGNED NOT NULL DEFAULT 0, `barred` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
