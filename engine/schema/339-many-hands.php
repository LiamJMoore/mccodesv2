<?php
// Great works: priced by how many people play, and built with shifts and materials as well as money (engine/mods/Works.php).
// What stands already, or is being raised, is of size 100: the price and the upkeep it was begun with.
return [
    // size: percent of the full price, fixed on the day it is begun. hands: how much of this stage was done by shifts, in dollars
    "ALTER TABLE `v4_works` ADD COLUMN `size` TINYINT UNSIGNED NOT NULL DEFAULT 100",
    "ALTER TABLE `v4_works` ADD COLUMN `hands` BIGINT NOT NULL DEFAULT 0",
    // kind: '' money, 'shift', or 'goods', which are `qty` of `item`
    "ALTER TABLE `v4_work_gifts` ADD COLUMN `kind` VARCHAR(5) NOT NULL DEFAULT ''",
    "ALTER TABLE `v4_work_gifts` ADD COLUMN `item` INT NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_work_gifts` ADD COLUMN `qty` INT NOT NULL DEFAULT 0",
    // `total` has everything in it, in dollars; these say how much of that was work and materials
    "ALTER TABLE `v4_work_givers` ADD COLUMN `shifts` INT NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_work_givers` ADD COLUMN `worked` BIGINT NOT NULL DEFAULT 0",
    "ALTER TABLE `v4_work_givers` ADD COLUMN `brought` BIGINT NOT NULL DEFAULT 0",
    "CREATE TABLE IF NOT EXISTS `v4_work_shifts` (
        `userid` INT NOT NULL,
        `day` DATE NOT NULL,
        `n` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
