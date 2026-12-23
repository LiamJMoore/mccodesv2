<?php
// Bringing a friend (engine/mods/Invites.php). `referals`, from v2, goes on counting who brought whom; these say what has come of it
return [
    "CREATE TABLE IF NOT EXISTS `v4_invite_codes` (
        `userid` INT NOT NULL PRIMARY KEY,
        `code` CHAR(6) NOT NULL,
        `words` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `made` INT UNSIGNED NOT NULL,
        UNIQUE KEY `one_each` (`code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `days` is how many days the friend has really played since; `closed` when they said it is nobody's business
    "CREATE TABLE IF NOT EXISTS `v4_invites` (
        `friend` INT NOT NULL PRIMARY KEY,
        `by` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `days` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        `last_day` INT UNSIGNED NOT NULL DEFAULT 0,
        `closed` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `theirs` (`by`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `paid` is about the one who invited: 0 to come, 1 paid, 2 nothing to pay. `week` is when it was paid, `day` the day it was reached
    "CREATE TABLE IF NOT EXISTS `v4_invite_steps` (
        `friend` INT NOT NULL,
        `step` TINYINT UNSIGNED NOT NULL,
        `by` INT NOT NULL,
        `day` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `paid` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `week` CHAR(8) NOT NULL DEFAULT '',
        PRIMARY KEY (`friend`, `step`),
        KEY `owed` (`paid`, `by`),
        KEY `theirs` (`by`, `week`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // who was brought before today keeps what was paid for them, and counts from here: a level they have already is written down as behind them
    'INSERT IGNORE INTO `v4_invites` (`friend`, `by`, `at`) SELECT `r`.`refREFED`, MIN(`r`.`refREFER`), MIN(`r`.`refTIME`) FROM `referals` AS `r` INNER JOIN `users` AS `u` ON `u`.`userid` = `r`.`refREFED`
        WHERE `r`.`refREFER` > 0 AND `r`.`refREFED` > 0 AND `r`.`refREFER` <> `r`.`refREFED` GROUP BY `r`.`refREFED`',
    'INSERT IGNORE INTO `v4_invite_steps` (`friend`, `step`, `by`, `day`, `at`, `paid`) SELECT `i`.`friend`, 5, `i`.`by`, 0, `i`.`at`, 2 FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` WHERE `i`.`days` = 0 AND `u`.`level` >= 5',
    'INSERT IGNORE INTO `v4_invite_steps` (`friend`, `step`, `by`, `day`, `at`, `paid`) SELECT `i`.`friend`, 10, `i`.`by`, 0, `i`.`at`, 2 FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` WHERE `i`.`days` = 0 AND `u`.`level` >= 10',
    'INSERT IGNORE INTO `v4_invite_steps` (`friend`, `step`, `by`, `day`, `at`, `paid`) SELECT `i`.`friend`, 25, `i`.`by`, 0, `i`.`at`, 2 FROM `v4_invites` AS `i` INNER JOIN `users` AS `u` ON `u`.`userid` = `i`.`friend` WHERE `i`.`days` = 0 AND `u`.`level` >= 25',
    // both were read from end to end each time somebody asked
    'ALTER TABLE `v4_marks` ADD KEY `v7_theirs` (`userid`)',
    'ALTER TABLE `referals` ADD KEY `v7_by` (`refREFER`), ADD KEY `v7_who` (`refREFED`)',
];
