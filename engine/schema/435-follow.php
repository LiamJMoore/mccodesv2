<?php
// Whom a player follows (engine/mods/Follow.php): p a person, g a gang, f a company, with the name it had when it was last heard of, whether it is gone (`over`), and
// `was`: the level a person had then, or who ran the gang or owned the company. `v4_follow_me` is
// when a player was last told, up to which line of v4_follow_log, up to which they have read, whether they want the bell rung at all,
// and since when (`loud`) if it was off before
return [
'CREATE TABLE IF NOT EXISTS `v4_follow` (
    `userid` INT NOT NULL,
    `kind` CHAR(1) NOT NULL,
    `target` INT NOT NULL,
    `name` VARCHAR(80) NOT NULL DEFAULT \'\',
    `since` INT UNSIGNED NOT NULL,
    `over` TINYINT NOT NULL DEFAULT 0,
    `was` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `kind`, `target`),
    KEY `target` (`kind`, `target`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_follow_me` (
    `userid` INT NOT NULL PRIMARY KEY,
    `rung` INT UNSIGNED NOT NULL DEFAULT 0,
    `told` INT UNSIGNED NOT NULL DEFAULT 0,
    `seen` INT UNSIGNED NOT NULL DEFAULT 0,
    `quiet` TINYINT NOT NULL DEFAULT 0,
    `loud` INT UNSIGNED NOT NULL DEFAULT 0,
    `new_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `new_n` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `turn` (`quiet`, `told`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
