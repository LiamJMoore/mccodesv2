<?php
// The Drafting Room (engine/mods/Drafts.php): jobs that players draw and dare each other to do.
return [
// one job. `userid` drew it; `city` is set instead for the ones the city's own people drew. `state`: draft, out (anybody can try it), gone (its drafter took it
// back) or down (staff did, and `why`). `proof` is the way its drafter got out. `people` and `beaten` count players, once each; residents are counted apart.
// `rank` is what the board is sorted by: the ratings, with a few middling ones thrown in so that one friend is not enough.
"CREATE TABLE IF NOT EXISTS `v4_drafts` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL DEFAULT 0,
    `city` VARCHAR(12) NULL,
    `name` VARCHAR(255) NOT NULL,
    `note` TEXT NOT NULL,
    `plan` TEXT NOT NULL,
    `hash` CHAR(32) NOT NULL,
    `state` VARCHAR(6) NOT NULL DEFAULT 'draft',
    `grade` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `points` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `proof` VARCHAR(150) NOT NULL DEFAULT '',
    `rev` INT UNSIGNED NOT NULL DEFAULT 1,
    `made` INT UNSIGNED NOT NULL,
    `out_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `tries` INT UNSIGNED NOT NULL DEFAULT 0,
    `people` INT UNSIGNED NOT NULL DEFAULT 0,
    `beaten` INT UNSIGNED NOT NULL DEFAULT 0,
    `stars` INT UNSIGNED NOT NULL DEFAULT 0,
    `votes` INT UNSIGNED NOT NULL DEFAULT 0,
    `rank` DECIMAL(5,3) NOT NULL DEFAULT 3.000,
    `best_moves` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `best_by` INT NOT NULL DEFAULT 0,
    `best_run` VARCHAR(150) NOT NULL DEFAULT '',
    `best_secs` INT UNSIGNED NOT NULL DEFAULT 0,
    `secs_by` INT NOT NULL DEFAULT 0,
    `first_by` INT NOT NULL DEFAULT 0,
    `first_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `crowd` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `crowd_out` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `crowd_due` INT UNSIGNED NOT NULL DEFAULT 0,
    `crowd_say` TEXT NULL,
    `day_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `why` VARCHAR(255) NOT NULL DEFAULT '',
    UNIQUE KEY `city` (`city`),
    KEY `board` (`state`, `rank`),
    KEY `new` (`state`, `out_at`),
    KEY `mine` (`userid`, `state`),
    KEY `same` (`hash`),
    KEY `crowd` (`crowd_due`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// what a player knows of a job and has done there. `known` is how many turns of the rounds they have watched, `traps` the plates and boards they have found.
// `counts`: 0 they have not finished a night there yet, 1 they are a stranger to whoever drew it, 2 they are not, and nothing they do pays or rates
"CREATE TABLE IF NOT EXISTS `v4_draft_marks` (
    `design` INT UNSIGNED NOT NULL,
    `userid` INT NOT NULL,
    `tries` INT UNSIGNED NOT NULL DEFAULT 0,
    `moves` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `secs` INT UNSIGNED NOT NULL DEFAULT 0,
    `clean` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `beaten_at` INT UNSIGNED NOT NULL DEFAULT 0,
    `known` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `traps` VARCHAR(150) NOT NULL DEFAULT '',
    `stars` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `counts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`design`, `userid`),
    KEY `board` (`design`, `moves`, `secs`),
    KEY `theirs` (`userid`, `beaten_at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the night a player is in, or the last one they were in. `no` goes up with each, so an old page cannot move in a new night
"CREATE TABLE IF NOT EXISTS `v4_draft_runs` (
    `userid` INT NOT NULL PRIMARY KEY,
    `no` INT UNSIGNED NOT NULL DEFAULT 1,
    `design` INT UNSIGNED NOT NULL,
    `rev` INT UNSIGNED NOT NULL,
    `moves` VARCHAR(150) NOT NULL DEFAULT '',
    `state` VARCHAR(6) NOT NULL DEFAULT 'on',
    `known` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `traps` VARCHAR(150) NOT NULL DEFAULT '',
    `began` INT UNSIGNED NOT NULL DEFAULT 0,
    `secs` INT UNSIGNED NOT NULL DEFAULT 0,
    `news` VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// a player at the drafting table and in other people's buildings. `owed` waits on the table until they come for it
"CREATE TABLE IF NOT EXISTS `v4_draft_people` (
    `userid` INT NOT NULL PRIMARY KEY,
    `rep` INT NOT NULL DEFAULT 0,
    `beaten` INT UNSIGNED NOT NULL DEFAULT 0,
    `firsts` INT UNSIGNED NOT NULL DEFAULT 0,
    `owed` INT UNSIGNED NOT NULL DEFAULT 0,
    `owed_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `owed_n` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `pay_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `pay_n` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `day_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `out_day` INT UNSIGNED NOT NULL DEFAULT 0,
    `out_n` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    KEY `rep` (`rep`),
    KEY `beaten` (`beaten`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// the job of each day
"CREATE TABLE IF NOT EXISTS `v4_draft_days` (
    `day` INT UNSIGNED NOT NULL PRIMARY KEY,
    `design` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
// where people were caught
"CREATE TABLE IF NOT EXISTS `v4_draft_falls` (
    `design` INT UNSIGNED NOT NULL,
    `cell` TINYINT UNSIGNED NOT NULL,
    `n` INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`design`, `cell`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
