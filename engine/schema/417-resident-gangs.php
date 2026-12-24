<?php
// The residents' gangs have a clock of their own (`due`) and are not all of one size. A name that has come down rests before it is over a door
// again (v4_resident_charters; `times` it has been closed, and `how` the last time), and there is room for more players in the gangs there are
return [
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `size` TINYINT UNSIGNED NOT NULL DEFAULT 6',
'ALTER TABLE `v4_resident_gangs` ADD COLUMN `due` INT UNSIGNED NOT NULL DEFAULT 0',
'ALTER TABLE `v4_resident_gangs` ADD KEY `due` (`due`)',
'CREATE TABLE IF NOT EXISTS `v4_resident_charters` (
    `charter` VARCHAR(12) NOT NULL PRIMARY KEY,
    `rest` INT UNSIGNED NOT NULL,
    `times` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `how` VARCHAR(8) NOT NULL DEFAULT \'\'
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'UPDATE `gangs` AS `g` INNER JOIN `v4_resident_gangs` AS `x` ON `x`.`gang` = `g`.`gangID` SET `g`.`gangCAPACITY` = GREATEST(`g`.`gangCAPACITY`, 15)',
];
