<?php
// A price on a head has a reason and an answer (engine/mods/Bounties.php). `reason` is one of MCC_BOUNTY_REASONS and `reason_n` its figure when it
// was placed; `purse` is the part of the fee still kept for the hunted, out of `purse_all`; `seen_off` counts the hunters who tried and lost
return [
    "ALTER TABLE `v3_bounties`
        ADD COLUMN `reason` VARCHAR(8) NOT NULL DEFAULT '',
        ADD COLUMN `reason_n` BIGINT NOT NULL DEFAULT 0,
        ADD COLUMN `purse` BIGINT NOT NULL DEFAULT 0,
        ADD COLUMN `purse_all` BIGINT NOT NULL DEFAULT 0,
        ADD COLUMN `seen_off` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
        ADD COLUMN `ends` INT UNSIGNED NOT NULL DEFAULT 0",
    "ALTER TABLE `v3_bounties` MODIFY COLUMN `status` ENUM('open', 'collected', 'withdrawn', 'bought', 'outlived', 'expired') NOT NULL DEFAULT 'open'",
    'ALTER TABLE `v3_bounties` ADD KEY `v4_due` (`status`, `ends`), ADD KEY `v4_closed` (`closed`)',
    'CREATE TABLE IF NOT EXISTS `v4_bounty_tries` (
        `bounty` INT NOT NULL,
        `hunter` INT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`bounty`, `hunter`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    // a price that is up today has thirty days from today, the longest there is, and then goes back to whoever placed it
    "UPDATE `v3_bounties` SET `ends` = UNIX_TIMESTAMP() + 30 * 86400 WHERE `status` = 'open' AND `ends` = 0",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_bounty_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_bounty_due')",
];
