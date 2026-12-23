<?php
// What became of each press of a button, kept for half an hour (engine/mods/Press.php), so a player whose signal dropped can be told the truth.
// state: 0 arrived and being dealt with, 1 dealt with, 2 the page broke half way, 3 given up before it arrived, so it will be refused if it still does
return [
"CREATE TABLE IF NOT EXISTS `v4_presses` (
    `userid` INT NOT NULL,
    `n` VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    `state` TINYINT NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `card` TEXT NOT NULL,
    PRIMARY KEY (`userid`, `n`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
