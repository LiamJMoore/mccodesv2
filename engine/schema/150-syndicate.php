<?php
// Gangs: money lent from the vault, the vault's own book, kit that stays out for a war or an operation, and operations planned over days
return [
// what the president has decided about lending. No row: the gang does not lend
"CREATE TABLE IF NOT EXISTS `v4_gang_lending` (
    `gang` INT NOT NULL PRIMARY KEY,
    `open` TINYINT NOT NULL DEFAULT 0,
    `each` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `total` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `days` TINYINT UNSIGNED NOT NULL DEFAULT 7,
    `rate` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `late` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `wait` TINYINT UNSIGNED NOT NULL DEFAULT 2
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// `live` is 1 while it is asked for or owed and NULL afterwards, so nobody can have two. The terms are copied from the row above when it is
// asked for: what somebody agreed to does not change under them. seen: the last line of the player's own ledger a share has been taken from
"CREATE TABLE IF NOT EXISTS `v4_gang_debts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `userid` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `state` VARCHAR(6) NOT NULL DEFAULT 'asked',
    `sum` BIGINT UNSIGNED NOT NULL,
    `fee` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `late` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `paid` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `cut` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `days` TINYINT UNSIGNED NOT NULL,
    `rate` TINYINT UNSIGNED NOT NULL,
    `extra` TINYINT UNSIGNED NOT NULL,
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    `asked` INT UNSIGNED NOT NULL,
    `given` INT UNSIGNED NOT NULL DEFAULT 0,
    `lender` INT NOT NULL DEFAULT 0,
    `due` INT UNSIGNED NOT NULL DEFAULT 0,
    `next` INT UNSIGNED NOT NULL DEFAULT 0,
    `told` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `gone` INT UNSIGNED NOT NULL DEFAULT 0,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    `seen` BIGINT NOT NULL DEFAULT 0,
    UNIQUE KEY `one` (`userid`, `live`),
    KEY `book` (`gang`, `live`, `state`),
    KEY `next` (`live`, `next`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// every change to a vault, whoever made it. userid did it (0: nobody did), other is who it went to or came for. Signed as the vault sees it
"CREATE TABLE IF NOT EXISTS `v4_gang_book` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `userid` INT NOT NULL DEFAULT 0,
    `other` INT NOT NULL DEFAULT 0,
    `money` BIGINT NOT NULL DEFAULT 0,
    `crystals` INT NOT NULL DEFAULT 0,
    KEY `gang` (`gang`, `id`),
    KEY `at` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// loans from the armoury that last until something is over. why: 'war' or 'op'
"CREATE TABLE IF NOT EXISTS `v4_gang_kit` (
    `loan` INT NOT NULL PRIMARY KEY,
    `gang` INT NOT NULL,
    `why` VARCHAR(4) NOT NULL,
    `by` INT NOT NULL,
    KEY `gang` (`gang`, `why`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// who is waiting for something that is out. held: it is back, and kept for them until then
"CREATE TABLE IF NOT EXISTS `v4_gang_wants` (
    `gang` INT NOT NULL,
    `item` INT NOT NULL,
    `userid` INT NOT NULL,
    `at` INT UNSIGNED NOT NULL,
    `held` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`gang`, `item`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// one operation at a time for a gang (`live`). at: the moment of the state it is in, when places close, when it happens, when the vote closes.
// tools, scout and away are tenths of a turn put in. part is the share of the pot still in hand, in ten thousandths
"CREATE TABLE IF NOT EXISTS `v4_gang_ops` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `gang` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `plan` VARCHAR(16) NOT NULL,
    `name` VARCHAR(120) NOT NULL,
    `state` VARCHAR(5) NOT NULL DEFAULT 'crew',
    `cut` TINYINT UNSIGNED NOT NULL,
    `by` INT NOT NULL,
    `made` INT UNSIGNED NOT NULL,
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    `cost` BIGINT UNSIGNED NOT NULL DEFAULT 0,
    `tools` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `scout` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `away` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `beat` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `trouble` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `part` INT UNSIGNED NOT NULL DEFAULT 10000,
    `log` TEXT NULL,
    `ended` INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY `one` (`gang`, `live`),
    KEY `past` (`gang`, `id`),
    KEY `due` (`live`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// a place in the crew. userid 0 is somebody hired, by name. weak: whoever could be found when a member vanished and nobody could pay
"CREATE TABLE IF NOT EXISTS `v4_gang_op_crew` (
    `op` INT UNSIGNED NOT NULL,
    `seat` TINYINT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `live` TINYINT NULL DEFAULT 1,
    `name` VARCHAR(40) NOT NULL DEFAULT '',
    `weak` TINYINT NOT NULL DEFAULT 0,
    `since` INT UNSIGNED NOT NULL,
    `turns` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `last` INT UNSIGNED NOT NULL DEFAULT 0,
    `votes` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`op`, `seat`),
    UNIQUE KEY `one` (`userid`, `live`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_gang_op_votes` (
    `op` INT UNSIGNED NOT NULL,
    `beat` TINYINT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `way` TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (`op`, `beat`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the moment the next thing falls due: a crew closing, a night, a vote, a debt
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_syn_due', '0', 'string' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_syn_due')",
];
