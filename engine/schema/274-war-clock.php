<?php
// When the next thing happens in any gang war, for the clock in engine/mods/GangWarNews.php. 0 is now: it looks for itself.
return [
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_war_due', '0', 'string' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_war_due')",
];
