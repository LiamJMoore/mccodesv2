<?php
// Where everybody with clout stood last Monday, and the last count of who has what (engine/mods/ResidentPower.php)
return ['ALTER TABLE `v4_resident_sway` ADD COLUMN `place` SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER `peak`',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'resident_power', '', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'resident_power')",
];
