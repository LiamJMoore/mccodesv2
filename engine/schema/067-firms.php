<?php
return [
    // a company. `class` is 1 or 2 (a giant): one of each a player. `day` is the last day whose books are closed, `tended`
    // the last day somebody in charge looked in, `ver` goes up with every change so that a form from an old page is refused.
    // rep, cond and heat are out of 1000. `st` is JSON: the store, the machines, the week's plan. `was` is the player whose v3 business it came from
    "CREATE TABLE IF NOT EXISTS `v4_firms` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `owner` INT NULL,
        `class` TINYINT UNSIGNED NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `name` VARCHAR(40) NOT NULL,
        `city` INT NOT NULL DEFAULT 1,
        `state` ENUM('open','quiet','closed') NOT NULL DEFAULT 'open',
        `opened` INT UNSIGNED NOT NULL,
        `till` BIGINT NOT NULL DEFAULT 0,
        `day` INT UNSIGNED NOT NULL,
        `tended` INT UNSIGNED NOT NULL,
        `size` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `wa` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `wb` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `price` SMALLINT UNSIGNED NOT NULL DEFAULT 100,
        `ads` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `upkeep` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `train` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `cover` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `wash` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `rough` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `rep` SMALLINT UNSIGNED NOT NULL DEFAULT 400,
        `cond` SMALLINT UNSIGNED NOT NULL DEFAULT 900,
        `morale` TINYINT UNSIGNED NOT NULL DEFAULT 50,
        `heat` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `stars` TINYINT UNSIGNED NOT NULL DEFAULT 5,
        `pull` INT UNSIGNED NOT NULL DEFAULT 100,
        `manager` INT NOT NULL DEFAULT 0,
        `hiring` VARCHAR(160) NOT NULL DEFAULT '',
        `ask` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `ver` INT UNSIGNED NOT NULL DEFAULT 1,
        `st` MEDIUMTEXT NOT NULL,
        `was` INT NULL,
        UNIQUE KEY `one_each` (`owner`, `class`),
        UNIQUE KEY `came_from` (`was`),
        KEY `trade` (`kind`, `state`, `pull`),
        KEY `behind` (`state`, `day`),
        KEY `run_by` (`manager`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the days everybody shares: the sky, the headline, and what things cost (JSON; '' until the day has come)
    "CREATE TABLE IF NOT EXISTS `v4_firm_days` (
        `day` INT UNSIGNED NOT NULL PRIMARY KEY,
        `sky` VARCHAR(8) NOT NULL,
        `news` TINYINT UNSIGNED NOT NULL,
        `active` INT UNSIGNED NOT NULL DEFAULT 0,
        `prices` VARCHAR(600) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // how much trade was after a market on a day, in hundredths of an ordinary company. Written once by the first to need it
    "CREATE TABLE IF NOT EXISTS `v4_firm_market` (
        `day` INT UNSIGNED NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `pulls` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`day`, `kind`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the books, a line a day. `inv` is money that is neither earned nor spent: put in or built with; `drawn` went to the owner
    "CREATE TABLE IF NOT EXISTS `v4_firm_books` (
        `firm` INT UNSIGNED NOT NULL,
        `day` INT UNSIGNED NOT NULL,
        `sales` BIGINT NOT NULL DEFAULT 0,
        `other` BIGINT NOT NULL DEFAULT 0,
        `goods` BIGINT NOT NULL DEFAULT 0,
        `wages` BIGINT NOT NULL DEFAULT 0,
        `hands` BIGINT NOT NULL DEFAULT 0,
        `running` BIGINT NOT NULL DEFAULT 0,
        `fees` BIGINT NOT NULL DEFAULT 0,
        `upkeep` BIGINT NOT NULL DEFAULT 0,
        `losses` BIGINT NOT NULL DEFAULT 0,
        `built` BIGINT NOT NULL DEFAULT 0,
        `put` BIGINT NOT NULL DEFAULT 0,
        `drawn` BIGINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`firm`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_weeks` (
        `firm` INT UNSIGNED NOT NULL,
        `week` INT UNSIGNED NOT NULL,
        `sales` BIGINT NOT NULL,
        `net` BIGINT NOT NULL,
        `stars` TINYINT UNSIGNED NOT NULL,
        PRIMARY KEY (`firm`, `week`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // who works where: one post a player. `school` is what their courses add, as counted when they were taken on
    "CREATE TABLE IF NOT EXISTS `v4_firm_staff` (
        `userid` INT NOT NULL PRIMARY KEY,
        `firm` INT UNSIGNED NOT NULL,
        `post` VARCHAR(10) NOT NULL,
        `wage` INT UNSIGNED NOT NULL,
        `since` INT UNSIGNED NOT NULL,
        `courses` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `knows` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `earned` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `crew` (`firm`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // somebody asking for a post, or a company asking for somebody. At these terms, and no others
    "CREATE TABLE IF NOT EXISTS `v4_firm_asks` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `firm` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `post` VARCHAR(10) NOT NULL,
        `wage` INT UNSIGNED NOT NULL,
        `side` ENUM('asks','invited') NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        UNIQUE KEY `once_each` (`firm`, `userid`),
        KEY `theirs` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_owed` (
        `firm` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `amount` BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY (`firm`, `userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // what a player knows of a trade, 0 to 100, kept when they move on
    "CREATE TABLE IF NOT EXISTS `v4_firm_skill` (
        `userid` INT NOT NULL,
        `kind` VARCHAR(10) NOT NULL,
        `skill` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `kind`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_log` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `firm` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `text` VARCHAR(255) NOT NULL,
        KEY `of_firm` (`firm`, `id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
