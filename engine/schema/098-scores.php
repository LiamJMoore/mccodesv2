<?php
// LMCodes: the big scores: the job a crew is working on, who is on it, and what each player keeps between them.
return [
    // `looks`, `prep` and `night` are JSON: what has been seen of the place, what has been got ready, and the night as it stands (engine/mods/ScoreNight.php)
    "CREATE TABLE IF NOT EXISTS `v4_scores` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `job` VARCHAR(12) NOT NULL,
        `rule` VARCHAR(8) NOT NULL DEFAULT '',
        `leader` INT NOT NULL,
        `city` INT NOT NULL,
        `gang` INT NOT NULL DEFAULT 0,
        `share` VARCHAR(8) NOT NULL DEFAULT 'none',
        `state` VARCHAR(8) NOT NULL DEFAULT 'plan',
        `looks` VARCHAR(400) NOT NULL DEFAULT '{}',
        `wary` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `prep` TEXT NOT NULL,
        `night` MEDIUMTEXT NOT NULL,
        `lose` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `driver` INT NOT NULL DEFAULT 0,
        `chase` INT UNSIGNED NOT NULL DEFAULT 0,
        `result` TEXT NOT NULL,
        `rev` INT UNSIGNED NOT NULL DEFAULT 1,
        `created` INT UNSIGNED NOT NULL,
        `touched` INT UNSIGNED NOT NULL,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `by_state` (`state`, `touched`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // userid 0 is a specialist, named in `who`. A slot is taken once, and a specialist is on a crew once
    "CREATE TABLE IF NOT EXISTS `v4_score_crew` (
        `score` INT UNSIGNED NOT NULL,
        `slot` TINYINT UNSIGNED NOT NULL,
        `userid` INT NOT NULL DEFAULT 0,
        `who` VARCHAR(10) NOT NULL DEFAULT '',
        `plan` VARCHAR(300) NOT NULL DEFAULT '',
        `stand` VARCHAR(6) NOT NULL DEFAULT 'hide',
        `joined` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`score`, `slot`),
        KEY `by_player` (`userid`, `score`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `score` is the job the player is on now, 0 for none: they join with UPDATE ... WHERE score = 0, so they are on one at most
    "CREATE TABLE IF NOT EXISTS `v4_score_players` (
        `userid` INT NOT NULL PRIMARY KEY,
        `score` INT UNSIGNED NOT NULL DEFAULT 0,
        `report` INT UNSIGNED NOT NULL DEFAULT 0,
        `free_at` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
