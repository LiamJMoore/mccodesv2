<?php
// The key that every answer in the city is worked out from. It is made here, once, and is different in every game, so that
// reading the source or playing somebody else's game gives nothing away. Changing it changes every open puzzle.
return array_map(fn (string $name, string $value): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')", ['engine_secrets_key', 'engine_secrets_rev', 'engine_secrets_news'], [bin2hex(random_bytes(32)), '1', '']);
