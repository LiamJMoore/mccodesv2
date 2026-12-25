<?php
// What came in for Old Man Harrow, a line a day for each kind and city (engine/mods/Harrow.php). Kinds: street, hall, means, firm, gang
return [
'CREATE TABLE IF NOT EXISTS `v4_harrow_takes` (
    `day` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `city` INT NOT NULL DEFAULT 0,
    `n` INT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `owed` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`day`, `kind`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
