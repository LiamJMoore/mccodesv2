<?php
// What a player is known for (engine/mods/Ability.php). Which ability is in use, and which ways of using one have been learned, are rows of v4_skills beside the
// skills, so that what hands skills back or on takes them along. Here is what has to outlive that: when it was last changed, what is open now, and a take left with a buyer
return ["CREATE TABLE IF NOT EXISTS `v4_abilities` (
    `userid` INT NOT NULL PRIMARY KEY,
    `known` VARCHAR(8) NOT NULL DEFAULT '',
    `changed` INT UNSIGNED NOT NULL DEFAULT 0,
    `offer` VARCHAR(8) NOT NULL DEFAULT '',
    `offer_ref` BIGINT NOT NULL DEFAULT 0,
    `offer_until` INT UNSIGNED NOT NULL DEFAULT 0,
    `kept` BIGINT NOT NULL DEFAULT 0,
    `kept_more` BIGINT NOT NULL DEFAULT 0,
    `kept_at` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
