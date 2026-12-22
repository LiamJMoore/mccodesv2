<?php
// What players lay by between one crisis and the next, the settings that say what is on without a query, and the permission to run them.
$setting = fn (string $name, string $value, string $type): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '{$value}', '{$type}' FROM DUAL
    WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return ["CREATE TABLE IF NOT EXISTS `v4_crisis_watch` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `what` ENUM('watch', 'goods') NOT NULL,
    `points` INT NOT NULL,
    `used` TINYINT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`, `what`),
    KEY `waiting` (`used`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
$setting('engine_crisis', '', 'string'),               // id:key:phase:branch:ends while one is on
$setting('engine_crisis_due', '0', 'int'),             // when something next has to happen
$setting('engine_crisis_next', '', 'string'),          // key:when:told, the one that is coming
$setting('engine_crisis_scars', '', 'string'),         // key.ending.until, one after another: what the last ones left behind
$setting('engine_crisis_auto', '1', 'int'),            // whether they begin by themselves
$setting('engine_crisis_scale', '100', 'int'),         // percent: how hard the owner wants them
'ALTER TABLE `staff_roles` ADD COLUMN `manage_crises` TINYINT(1) NOT NULL DEFAULT 0'];
