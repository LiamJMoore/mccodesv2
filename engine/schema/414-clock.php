<?php
// The city's clock (engine/mods/Clock.php): when the residents' next round, and the next look at the auctions, are due; and when clock.php last ran
return [
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_resident_due', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_resident_due')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_auction_due', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_auction_due')",
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_clock_at', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_clock_at')",
];
