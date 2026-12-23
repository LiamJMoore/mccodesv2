<?php
// The Tip: what people threw away, how far each heap has been dug, and who has dug today (engine/mods/Tip.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_tip` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `city` INT NOT NULL,
    `item` INT NOT NULL,
    `by` INT NOT NULL DEFAULT 0,
    `at` INT NOT NULL,
    KEY `city` (`city`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_tip_heaps` (
    `city` INT NOT NULL,
    `heap` TINYINT NOT NULL,
    `digs` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`city`, `heap`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_tip_days` (
    `userid` INT NOT NULL PRIMARY KEY,
    `day` DATE NOT NULL,
    `digs` TINYINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
