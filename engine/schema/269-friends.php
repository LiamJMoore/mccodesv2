<?php
// Friends who both said yes (engine/mods/Friends.php). `friendslist`, from v2, goes on being each player's own list: a friendship has a row there on both
// sides, and one here to say that both agreed. An entry from before, with nothing here, stays with whoever made it and nobody is told.
return [
// `a` is the smaller number of the two; `a_called` is when a last called b to a crew
"CREATE TABLE IF NOT EXISTS `v4_friends` (
    `a` INT NOT NULL,
    `b` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `a_called` INT UNSIGNED NOT NULL DEFAULT 0,
    `b_called` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`a`, `b`),
    KEY `other` (`b`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `state`: open, back (taken back) or no. `shown` is whether the one who asked still sees it waiting: a no looks the same to them as no answer.
// `told` is when the other last had a message about it, `refused` when they last said no
"CREATE TABLE IF NOT EXISTS `v4_friend_asks` (
    `asker` INT NOT NULL,
    `target` INT NOT NULL,
    `state` VARCHAR(4) NOT NULL DEFAULT 'open',
    `at` INT UNSIGNED NOT NULL,
    `shown` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `told` INT UNSIGNED NOT NULL DEFAULT 0,
    `refused` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`asker`, `target`),
    KEY `waiting` (`target`, `state`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what a player has chosen, once they have: no row is yes to both. `day` and `sent` count the asks of one day
"CREATE TABLE IF NOT EXISTS `v4_friend_prefs` (
    `userid` INT NOT NULL PRIMARY KEY,
    `asks` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `about` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `day` DATE NOT NULL DEFAULT '2000-01-01',
    `sent` SMALLINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the colour of the card a member has mounted the picture on
"ALTER TABLE `friendslist` ADD COLUMN `fl_TINT` TINYINT UNSIGNED NOT NULL DEFAULT 0",
"ALTER TABLE `friendslist` ADD INDEX `v4_added` (`fl_ADDED`)",
];
