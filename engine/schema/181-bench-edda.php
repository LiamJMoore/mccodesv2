<?php
// Edda Cope, who runs the hall, among the people a player can come to know; and until when each of the hall's good turns lasts.
preg_match('/^ties: ([^\n]*)/m', require dirname(__DIR__) . '/souls/bench.php', $of);
preg_match_all('/(\w+)([+-]\d+)/', $of[1], $each, PREG_SET_ORDER);
return [
"INSERT IGNORE INTO `v4_souls` (`who`) VALUES ('edda')",
'INSERT IGNORE INTO `v4_souls_ties` (`a`, `b`, `val`) VALUES ' . implode(', ', array_map(fn (array $t): string => "('edda', '{$t[1]}', " . (int)$t[2] . ')', $each)),
"INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_bench_good', '', 'string' FROM (SELECT 1 AS `x`) AS `one` WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_bench_good')",
];
