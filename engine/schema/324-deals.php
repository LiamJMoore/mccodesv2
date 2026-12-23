<?php
// Deals between two players (engine/mods/Deals.php). A deal holds nothing: it says what each would give, and which version each has said yes to.
// `side` is whose line it is; `asked` is whoever wrote it there, when that was the other one
return [
"CREATE TABLE IF NOT EXISTS `v4_deals` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `state` VARCHAR(4) NOT NULL DEFAULT 'open',
    `ver` INT NOT NULL DEFAULT 1,
    `yes_a` TINYINT NOT NULL DEFAULT 0,
    `yes_b` TINYINT NOT NULL DEFAULT 0,
    `rung_a` INT NOT NULL DEFAULT 0,
    `rung_b` INT NOT NULL DEFAULT 0,
    `last_by` INT NOT NULL DEFAULT 0,
    `last` VARCHAR(255) NOT NULL DEFAULT '',
    `made` INT NOT NULL,
    `touched` INT NOT NULL,
    `ip_a` VARCHAR(255) NOT NULL DEFAULT '',
    `ip_b` VARCHAR(255) NOT NULL DEFAULT '',
    KEY `by_a` (`a`, `state`),
    KEY `by_b` (`b`, `state`),
    KEY `by_state` (`state`, `touched`),
    KEY `by_time` (`touched`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_deal_lines` (
    `deal` INT NOT NULL,
    `side` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `ref` INT NOT NULL DEFAULT 0,
    `qty` INT NOT NULL,
    `asked` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`deal`, `side`, `kind`, `ref`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
