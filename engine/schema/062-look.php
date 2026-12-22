<?php
// what administrators chose on staff_look.php. Empty means the game's own (engine/mods/Look.php)
return array_map(fn (string $name): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')", ['look_accent', 'look_mark', 'look_login']);
