<?php
/**
 * Contests more people can win (engine/mods/Contests.php). kind: 'one' board for everybody, a 'band' of levels each with a board of its
 * own, or 'gang' against gang. mark: the score that pays everybody who reaches it, up to mark_cap of them. What was running stays 'one'.
 */
return [
    "ALTER TABLE `v4_contests` ADD COLUMN `kind` VARCHAR(8) NOT NULL DEFAULT 'one'",
    'ALTER TABLE `v4_contests` ADD COLUMN `mark` INT UNSIGNED NOT NULL DEFAULT 0',
    "ALTER TABLE `v4_contests` ADD COLUMN `mark_prize` VARCHAR(500) NOT NULL DEFAULT ''",
    'ALTER TABLE `v4_contests` ADD COLUMN `mark_cap` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_contests` ADD COLUMN `mark_paid` SMALLINT UNSIGNED NOT NULL DEFAULT 0',
    // band: the one they were in when they first scored. gang: the one they first scored for, and given: what they have scored for it. marked: when the mark paid them
    'ALTER TABLE `v4_contest_scores` ADD COLUMN `band` TINYINT UNSIGNED NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_contest_scores` ADD COLUMN `gang` INT NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_contest_scores` ADD COLUMN `given` BIGINT NOT NULL DEFAULT 0',
    'ALTER TABLE `v4_contest_scores` ADD COLUMN `marked` INT UNSIGNED NOT NULL DEFAULT 0',
    // place is 11, 12, 13 for the first band, 21 for the second and so on; 101, 102, 103 for gangs, with whoever gave the most as the player
    'ALTER TABLE `v4_contest_wins` ADD COLUMN `gang` INT NOT NULL DEFAULT 0',
    "ALTER TABLE `v4_contest_wins` ADD COLUMN `gang_name` VARCHAR(255) NOT NULL DEFAULT ''",
];
