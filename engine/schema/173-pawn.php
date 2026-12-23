<?php
// The pawnbroker: what is held against a loan, and what was never collected (engine/mods/Pawn.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_pawns` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `item` INT NOT NULL,
    `loan` INT NOT NULL,
    `price` BIGINT NOT NULL,
    `due` INT NOT NULL,
    KEY `owner` (`userid`, `due`),
    KEY `due` (`due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
