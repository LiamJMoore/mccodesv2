<?php
// The Wire is read by kind as well as whole. Happenings: which one was last announced, and a switch for staff
// ('' follows the timetable, 'off' stops them all, 'blackout:1790000000' runs one until that moment).
return ['ALTER TABLE `v4_wire` ADD INDEX IF NOT EXISTS `by_kind` (`kind`, `id`)',
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_happening_said', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_happening_said')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_happening', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_happening')"];
