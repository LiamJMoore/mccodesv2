<?php
// An election called for today (engine/mods/StringsVote.php): which one is on, or ''. hall_snap() in engine/mods/CityHall.php says what is in it.
return ["INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_hall_snap', '', 'string' FROM DUAL
     WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_hall_snap')"];
