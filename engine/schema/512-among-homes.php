<?php
// Where in their city a resident lives (engine/mods/Among.php): one of 960 numbers, forty to a street. It follows from who they are, so nobody new has to be given one;
// `flat` is for whoever has moved. The 960 is MCC_AMONG_LOTS, and may not change without a step here
return [
'ALTER TABLE `v4_residents` ADD COLUMN `flat` SMALLINT UNSIGNED NULL DEFAULT NULL, ADD COLUMN `lot` SMALLINT UNSIGNED GENERATED ALWAYS AS (COALESCE(`flat`, `userid` % 960)) STORED, ADD KEY `lives_at` (`home`, `lot`, `state`)',
// the married share a door already
'UPDATE `v4_residents` AS `r` INNER JOIN `v4_lives` AS `l` ON `l`.`userid` = `r`.`userid` SET `r`.`flat` = `l`.`spouse` % 960 WHERE `l`.`spouse` > 0 AND `l`.`spouse` < `r`.`userid` AND `r`.`flat` IS NULL',
];
