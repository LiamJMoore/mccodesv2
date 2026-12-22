<?php
/**
 * The v3 businesses become companies: the corner shop a newsstand, the chop shop a garage, the nightclub a nightclub and
 * the backroom casino a casino. What was paid for the business and its levels is worth at least as much here, counted
 * at today's opening prices: as size, and whatever is over goes into the new till with what was waiting in the old one
 * (never less than a new company starts with). `was` can hold each old owner once, so running this again moves nobody twice.
 *
 *            paid at level 1 to 5                size given and what it is worth                       over, into the till
 *   shop     100,000 to 300,000                  1 to 5: 25,000 to 92,500                             75,000 to 207,500
 *   garage   500,000 to 1,500,000                1 to 5: 140,000 to 518,000                           360,000 to 982,000
 *   club     2,500,000 to 7,500,000              1 to 5: 1,000,000 to 3,700,000                       1,500,000 to 3,800,000
 *   casino   10,000,000 to 30,000,000            1, 1, 2, 2, 3: 14,000,000 to 27,300,000              at least the opening float
 */
return [
    "INSERT IGNORE INTO `v4_firms` (`owner`, `class`, `kind`, `name`, `city`, `opened`, `till`, `day`, `tended`, `size`, `st`, `was`)
     SELECT `m`.`userid`, `m`.`class`, `m`.`kind`, `m`.`name`, `m`.`city`, `m`.`bought`,
            GREATEST(`m`.`float`, `m`.`paid` - `m`.`price` * ELT(`m`.`size`, 100, 140, 195, 270, 370) / 100) + `m`.`waiting`,
            FLOOR(UNIX_TIMESTAMP() / 86400) - 1, FLOOR(UNIX_TIMESTAMP() / 86400), `m`.`size`, '', `m`.`userid`
     FROM (
         SELECT `b`.`userid`, `b`.`bought`, COALESCE(`u`.`location`, 1) AS `city`, IF(`b`.`kind` = 'casino', 2, 1) AS `class`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 'stand', 'garage', 'club', 'casino') AS `kind`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 'The Corner Stand', 'The Old Garage', 'The Club', 'The Back Room Casino') AS `name`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 25000, 140000, 1000000, 14000000) + 0 AS `price`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 2500, 11200, 100000, 1680000) + 0 AS `float`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 100000, 500000, 2500000, 10000000) * (1 + 0.5 * (LEAST(5, GREATEST(1, `b`.`level`)) - 1)) AS `paid`,
                ELT(FIELD(`b`.`kind`, 'shop', 'garage', 'club', 'casino'), 125, 550, 2400, 8500) * (1 + 0.2 * (LEAST(5, GREATEST(1, `b`.`level`)) - 1))
                    * LEAST(24, FLOOR(GREATEST(0, UNIX_TIMESTAMP() - CAST(`b`.`collected` AS SIGNED)) / 3600)) AS `waiting`,
                IF(`b`.`kind` = 'casino', ELT(LEAST(5, GREATEST(1, `b`.`level`)), 1, 1, 2, 2, 3), LEAST(5, GREATEST(1, `b`.`level`))) + 0 AS `size`
         FROM `v3_business` AS `b` LEFT JOIN `users` AS `u` ON `u`.`userid` = `b`.`userid`
         WHERE `b`.`kind` IN ('shop', 'garage', 'club', 'casino')
     ) AS `m`",
];
