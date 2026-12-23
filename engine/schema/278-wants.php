<?php
// Buying orders: somebody wants a number of one thing at a price each, and the money for all of it was taken when they asked (engine/mods/Want.php). `left_n` is how many are still to come
return [
"CREATE TABLE IF NOT EXISTS `v4_wants` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `item` INT NOT NULL,
    `price` BIGINT NOT NULL,
    `asked` INT NOT NULL,
    `left_n` INT NOT NULL,
    `state` VARCHAR(5) NOT NULL DEFAULT 'open',
    `made` INT NOT NULL,
    `ends` INT NOT NULL,
    KEY `by_end` (`state`, `ends`),
    KEY `by_item` (`item`, `state`, `price`),
    KEY `by_owner` (`userid`, `state`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
