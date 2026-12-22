<?php
// The city's secrets (engine/mods/Secrets.php).
return [
    // what each player has found: 'f:chalkchild' for a loose find, 'h:lamp:2' for a step of a hunt; `city` is where they stood
    "CREATE TABLE IF NOT EXISTS `v4_secrets` (
        `userid` INT NOT NULL,
        `what` VARCHAR(40) NOT NULL,
        `city` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`userid`, `what`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the longer hunts: `step` is how many steps are done, `ready` when the next one can first be seen
    "CREATE TABLE IF NOT EXISTS `v4_secret_threads` (
        `userid` INT NOT NULL,
        `hunt` VARCHAR(24) NOT NULL,
        `step` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `began` INT UNSIGNED NOT NULL,
        `ready` INT UNSIGNED NOT NULL DEFAULT 0,
        `tries` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shut` INT UNSIGNED NOT NULL DEFAULT 0,
        `done` INT UNSIGNED NOT NULL DEFAULT 0,
        `way` CHAR(1) NOT NULL DEFAULT '',
        `post` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `hunt`),
        KEY `finished` (`hunt`, `done`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // one row a player: today's counts, the account of the night, what is worn and what stands on the shelf
    "CREATE TABLE IF NOT EXISTS `v4_secret_book` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` DATE NOT NULL DEFAULT '2000-01-01',
        `took` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `calls` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `shown` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `told_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `told` INT UNSIGNED NOT NULL DEFAULT 0,
        `rang_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `rang` INT UNSIGNED NOT NULL DEFAULT 0,
        `worn` VARCHAR(24) NOT NULL DEFAULT '',
        `shelf` VARCHAR(80) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_secret_keeps` (
        `userid` INT NOT NULL,
        `keep` VARCHAR(24) NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `used` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `keep`),
        KEY `who` (`keep`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_secret_pieces` (
        `userid` INT NOT NULL,
        `piece` TINYINT UNSIGNED NOT NULL,
        `qty` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `piece`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // a piece offered for another: the one offered is held here until somebody takes it or it is taken back
    "CREATE TABLE IF NOT EXISTS `v4_secret_swaps` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `gives` TINYINT UNSIGNED NOT NULL,
        `wants` TINYINT UNSIGNED NOT NULL,
        `state` VARCHAR(5) NOT NULL DEFAULT 'open',
        `taker` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL,
        KEY `board` (`state`, `id`),
        KEY `mine` (`userid`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the last call: who has heard which word, and the words that enough people have heard to be sure of
    "CREATE TABLE IF NOT EXISTS `v4_secret_heard` (
        `n` SMALLINT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`n`, `userid`),
        KEY `mine` (`userid`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_secret_wall` (
        `n` SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // hunts written by the owner on staff_secrets.php
    "CREATE TABLE IF NOT EXISTS `v4_secret_hunts` (
        `id` VARCHAR(24) NOT NULL PRIMARY KEY,
        `text` MEDIUMTEXT NOT NULL,
        `open` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `by` INT NOT NULL DEFAULT 0,
        `at` INT UNSIGNED NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
