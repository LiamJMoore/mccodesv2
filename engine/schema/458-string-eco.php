<?php
// Who has the money, once an hour and city by city, 0 being all of them (engine/mods/StringsEco.php). The line for all of them is written last: an hour without it is not finished
return [
'CREATE TABLE IF NOT EXISTS `v4_string_eco` (
    `hour` INT UNSIGNED NOT NULL,
    `city` INT NOT NULL,
    `folk` INT NOT NULL DEFAULT 0,
    `res_money` BIGINT NOT NULL DEFAULT 0,
    `saved` BIGINT NOT NULL DEFAULT 0,
    `gang` INT NOT NULL DEFAULT 0,
    `ill` INT NOT NULL DEFAULT 0,
    `jail` INT NOT NULL DEFAULT 0,
    `players` INT NOT NULL DEFAULT 0,
    `ply_money` BIGINT NOT NULL DEFAULT 0,
    `firms` INT NOT NULL DEFAULT 0,
    `staff` INT NOT NULL DEFAULT 0,
    `wages` BIGINT NOT NULL DEFAULT 0,
    `tills` BIGINT NOT NULL DEFAULT 0,
    `ply_tills` BIGINT NOT NULL DEFAULT 0,
    `gangs` INT NOT NULL DEFAULT 0,
    `vaults` BIGINT NOT NULL DEFAULT 0,
    `ply_vaults` BIGINT NOT NULL DEFAULT 0,
    `ten` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`hour`, `city`),
    KEY `town` (`city`, `hour`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
