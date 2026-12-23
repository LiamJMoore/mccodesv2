<?php
// People who are paid to stand between you and somebody else (engine/mods/Minders.php).
return [
    // One row for each person taken on. `born` is the card they came off (day * 10 + place in the hall), so nobody can be hired twice;
    // `seed` draws their face. `gone` is when they left, and `why` how. `settled` is the last day added up.
    "CREATE TABLE IF NOT EXISTS `v4_guard_men` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `born` INT UNSIGNED NOT NULL,
        `seed` INT UNSIGNED NOT NULL,
        `name` VARCHAR(40) NOT NULL,
        `trade` VARCHAR(10) NOT NULL,
        `temper` VARCHAR(10) NOT NULL,
        `flaw` VARCHAR(10) NOT NULL,
        `against` VARCHAR(10) NOT NULL,
        `grade` TINYINT UNSIGNED NOT NULL,
        `top` TINYINT UNSIGNED NOT NULL,
        `wage` INT UNSIGNED NOT NULL,
        `post` VARCHAR(6) NOT NULL DEFAULT '',
        `shift` VARCHAR(5) NOT NULL DEFAULT 'night',
        `loyal` TINYINT UNSIGNED NOT NULL DEFAULT 45,
        `know` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `flaw_seen` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `blows` INT UNSIGNED NOT NULL DEFAULT 0,
        `saves` INT UNSIGNED NOT NULL DEFAULT 0,
        `auto` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `hired` INT UNSIGNED NOT NULL,
        `paid_until` INT UNSIGNED NOT NULL,
        `settled` INT UNSIGNED NOT NULL,
        `talked` INT UNSIGNED NOT NULL DEFAULT 0,
        `bonus` INT UNSIGNED NOT NULL DEFAULT 0,
        `hurt_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `doctor` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `busy_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `train_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `bought_by` INT NOT NULL DEFAULT 0,
        `bought_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `gone` INT UNSIGNED NOT NULL DEFAULT 0,
        `why` VARCHAR(8) NOT NULL DEFAULT '',
        UNIQUE KEY `once` (`userid`, `born`),
        KEY `whose` (`userid`, `gone`, `post`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // Whose hall it is today: the level it was filled for, and which questions have been put to whom ('2:why,2:hurt').
    "CREATE TABLE IF NOT EXISTS `v4_guard_halls` (
        `userid` INT NOT NULL PRIMARY KEY,
        `day` INT UNSIGNED NOT NULL,
        `level` SMALLINT UNSIGNED NOT NULL,
        `asked` VARCHAR(255) NOT NULL DEFAULT ''
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // Offers made to somebody else's guard: one a day from each person to each guard.
    "CREATE TABLE IF NOT EXISTS `v4_guard_words` (
        `guard` INT UNSIGNED NOT NULL,
        `userid` INT NOT NULL,
        `day` INT UNSIGNED NOT NULL,
        `took` TINYINT UNSIGNED NOT NULL,
        PRIMARY KEY (`guard`, `userid`, `day`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
