<?php
// Two residents who keep fighting each other (engine/mods/ResidentTies.php): `a` is always the lower number. `run` is how many the last winner has won in a row,
// below nothing when that is `b`. `kind` is 'feud' while the city calls it one
return [
"CREATE TABLE IF NOT EXISTS `v4_resident_ties` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL DEFAULT '',
    `won_a` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `won_b` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `run` SMALLINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`a`, `b`),
    KEY `b` (`b`),
    KEY `kind` (`kind`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// somebody who has left is nobody's rival: whoever they fight next will do
'UPDATE `v4_residents` AS `r` INNER JOIN `v4_residents` AS `x` ON `x`.`userid` = `r`.`rival` SET `r`.`rival` = 0 WHERE `x`.`state` <> 1',
];
