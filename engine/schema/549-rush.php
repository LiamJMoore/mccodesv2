<?php
// The day Rush Courier Co came to ten times what it was that morning. Once, and only where the exchange has been open before: a new game has no such day behind it. `base` goes up with it, or the board would halve the share every midnight until it was cheap again
return [
"INSERT INTO `v4_share_news` (`stock`, `at`, `kind`, `was`, `now`, `n`)
    SELECT `s`.`id`, UNIX_TIMESTAMP(), 'mark', `d`.`open`, 10 * `d`.`open`, 10 FROM `v3_stocks` AS `s` INNER JOIN `v4_share_days` AS `d` ON `d`.`stock` = `s`.`id` AND `d`.`day` = (SELECT MAX(`x`.`day`) FROM `v4_share_days` AS `x` WHERE `x`.`stock` = `s`.`id`)
    WHERE `s`.`symbol` = 'RUSH' AND NOT EXISTS (SELECT 1 FROM `v4_share_news` AS `n` WHERE `n`.`kind` = 'mark')",
"UPDATE `v3_stocks` AS `s` INNER JOIN `v4_share_news` AS `n` ON `n`.`stock` = `s`.`id` AND `n`.`kind` = 'mark' SET `s`.`prev` = `s`.`price`, `s`.`price` = `n`.`now`, `s`.`base` = 10 * `s`.`base` WHERE `s`.`price` < `n`.`now`",
"UPDATE `v4_share_days` AS `d` INNER JOIN `v4_share_news` AS `n` ON `n`.`stock` = `d`.`stock` AND `n`.`kind` = 'mark' AND `d`.`day` = FLOOR(`n`.`at` / 86400) SET `d`.`high` = GREATEST(`d`.`high`, `n`.`now`), `d`.`close` = `n`.`now`",
"INSERT IGNORE INTO `v3_stock_history` (`stock`, `at`, `price`) SELECT `stock`, `at`, `now` FROM `v4_share_news` WHERE `kind` = 'mark'",
"INSERT INTO `v4_resident_news` (`at`, `kind`, `a`, `b`, `gang`, `city`, `big`, `text`) SELECT `at`, 'power', 0, 0, 0, 0, 3, 'Rush Courier Co has delivered its millionth parcel. Its shares are worth ten times what they were this morning, and the postman has bought a hat.' FROM `v4_share_news` WHERE `kind` = 'mark'",
];
