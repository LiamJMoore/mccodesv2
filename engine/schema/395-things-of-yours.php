<?php
// Things with a character of their own (engine/mods/Gear.php): what is cut into a piece, how long it has been carried, how many have had
// it, the most anybody paid, and the cities it has seen. Whatever is worn on the day this runs starts wearing in from that day.
return ["ALTER TABLE `v4_arms`
    ADD COLUMN `engraved` VARCHAR(255) NOT NULL DEFAULT '',
    ADD COLUMN `engraver` INT NOT NULL DEFAULT 0,
    ADD COLUMN `carried` INT NOT NULL DEFAULT 0,
    ADD COLUMN `since` INT NOT NULL DEFAULT 0,
    ADD COLUMN `owners` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN `best` BIGINT NOT NULL DEFAULT 0,
    ADD COLUMN `cities` VARCHAR(120) NOT NULL DEFAULT ''",
"UPDATE `v4_arms` SET `since` = UNIX_TIMESTAMP() WHERE `since` = 0 AND `place` IN ('equip_primary', 'equip_secondary', 'equip_armor')",
// counted from the history, so running it again gives the same
"UPDATE `v4_arms` AS `a` INNER JOIN (SELECT `piece`, COUNT(*) AS `n` FROM `v4_arms_log` WHERE `what` IN ('given', 'took') GROUP BY `piece`) AS `l` ON `l`.`piece` = `a`.`id` SET `a`.`owners` = LEAST(60000, 1 + `l`.`n`)"];
