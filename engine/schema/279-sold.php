<?php
// What things really sold for (engine/mods/Sold.php). One row for a thing, a day and a step of price (about a tenth): how many pairs of people dealt,
// how many things, and the money. The second table only says who has dealt with whom today, so that a pair counts once a day: the lower number stands under `seller`, whichever of them sold.
// The last weeks are filled in from what the game remembers already: the market's log and the lots that were sold.
$since = time() - 28 * 86400;
return [
"CREATE TABLE IF NOT EXISTS `v4_sold` (
    `item` INT NOT NULL,
    `day` DATE NOT NULL,
    `step` SMALLINT NOT NULL,
    `pairs` INT NOT NULL DEFAULT 0,
    `n` BIGINT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`item`, `day`, `step`),
    KEY `by_day` (`day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_sold_pairs` (
    `day` DATE NOT NULL,
    `item` INT NOT NULL,
    `seller` INT NOT NULL,
    `buyer` INT NOT NULL,
    PRIMARY KEY (`day`, `item`, `seller`, `buyer`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"INSERT IGNORE INTO `v4_sold` (`item`, `day`, `step`, `pairs`, `n`, `money`)
 SELECT `s`.`item`, DATE(FROM_UNIXTIME(`s`.`at`)), FLOOR(LN(`s`.`total` / `s`.`qty`) * 10), COUNT(DISTINCT LEAST(`s`.`seller`, `s`.`buyer`), GREATEST(`s`.`seller`, `s`.`buyer`)), SUM(`s`.`qty`), SUM(`s`.`total`)
 FROM (SELECT `imbITEM` AS `item`, `imbTIME` AS `at`, `imbADDER` AS `seller`, `imbBUYER` AS `buyer`, `imbPRICE` AS `total`,
            CAST(SUBSTRING_INDEX(SUBSTRING_INDEX(`imbCONTENT`, ' from the item market for $', 1), ' x', -1) AS UNSIGNED) AS `qty`
        FROM `imbuylogs` WHERE `imbTIME` > {$since} AND `imbCONTENT` LIKE '% from the item market for $%'
       UNION ALL SELECT `item`, `ends`, `seller`, `bidder`, `bid`, `qty` FROM `v3_auctions` WHERE `status` = 'sold' AND `ends` > {$since}) AS `s`
 INNER JOIN `users` AS `a` ON `a`.`userid` = `s`.`seller` INNER JOIN `users` AS `b` ON `b`.`userid` = `s`.`buyer`
 WHERE `s`.`qty` > 0 AND `s`.`total` >= `s`.`qty` AND (`a`.`user_level` <> 0 OR `b`.`user_level` <> 0)
 GROUP BY 1, 2, 3",
];
