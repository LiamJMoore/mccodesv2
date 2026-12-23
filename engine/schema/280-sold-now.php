<?php
// The usual price of each thing, worked out from v4_sold and kept until something is sold or the day turns (engine/mods/Sold.php). It can be emptied at any time
return [
"CREATE TABLE IF NOT EXISTS `v4_sold_now` (
    `item` INT NOT NULL PRIMARY KEY,
    `made` INT NOT NULL DEFAULT 0,
    `each_n` BIGINT NOT NULL DEFAULT 0,
    `low` BIGINT NOT NULL DEFAULT 0,
    `high` BIGINT NOT NULL DEFAULT 0,
    `sales` INT NOT NULL DEFAULT 0,
    `n` BIGINT NOT NULL DEFAULT 0,
    `last` BIGINT NOT NULL DEFAULT 0,
    `line` TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
