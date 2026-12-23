<?php
// The people behind the counters (engine/mods/Keepers.php): who keeps which shop, what they think of each player, and what they have against one another.
return [
    // who took a shop when it was first looked into: the key of somebody in engine/keepers/, so that it stays theirs when staff rename it. A table of its own, as a column in `shops` would break whatever writes whole rows there
    "CREATE TABLE IF NOT EXISTS `v4_keepers_shops` (
        `shop` INT NOT NULL PRIMARY KEY,
        `who` VARCHAR(12) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // likes: -100 to 100. days: days on which something was bought. *_day: the day (keepers_day()) something was last done. heard: {scene: day}. hag: the haggle of hag_day.
    // stole: the day something last went up a sleeve and was not missed. mem: [[kind, day, what, day it was brought up]]. slips: what was bought lately, for bringing back: [[item, how many, price of one, time]]. barred: they do not speak to the player until then
    "CREATE TABLE IF NOT EXISTS `v4_keepers_known` (
        `userid` INT NOT NULL,
        `shop` INT NOT NULL,
        `likes` SMALLINT NOT NULL DEFAULT 0,
        `met` INT NOT NULL DEFAULT 0,
        `days` INT NOT NULL DEFAULT 0,
        `buy_day` INT NOT NULL DEFAULT 0,
        `talk_day` INT NOT NULL DEFAULT 0,
        `hag_day` INT NOT NULL DEFAULT 0,
        `back_day` INT NOT NULL DEFAULT 0,
        `kept_week` INT NOT NULL DEFAULT 0,
        `stole` INT NOT NULL DEFAULT 0,
        `barred` INT NOT NULL DEFAULT 0,
        `heard` TEXT NOT NULL,
        `hag` TEXT NOT NULL,
        `mem` TEXT NOT NULL,
        `slips` TEXT NOT NULL,
        PRIMARY KEY (`userid`, `shop`),
        KEY `shop` (`shop`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one row a player, for what is limited over all the shops together: money off on `day`, the day something was last pocketed, and a message being carried ('lamb>pike')
    "CREATE TABLE IF NOT EXISTS `v4_keepers_day` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` INT NOT NULL DEFAULT 0,
        `saved` BIGINT NOT NULL DEFAULT 0,
        `took_day` INT NOT NULL DEFAULT 0,
        `word_day` INT NOT NULL DEFAULT 0,
        `word` VARCHAR(30) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how a quarrel stands, for the whole city. moved: how many messages have counted on `day`
    "CREATE TABLE IF NOT EXISTS `v4_keepers_ties` (
        `pair` VARCHAR(30) NOT NULL PRIMARY KEY,
        `val` SMALLINT NOT NULL DEFAULT -40,
        `at` INT NOT NULL DEFAULT 0,
        `mended` INT NOT NULL DEFAULT 0,
        `mender` INT NOT NULL DEFAULT 0,
        `day` INT NOT NULL DEFAULT 0,
        `moved` TINYINT NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
