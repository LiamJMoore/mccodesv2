<?php
// staff: applications, what the team thinks of them, and every choice on the benefits page. '' is the game's own default (MCC_STAFF_OPTIONS).
$opt = fn (string $name): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return ['CREATE TABLE IF NOT EXISTS `v4_staff_apps` (
    `id` INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `userid` INT NOT NULL,
    `at` INT NOT NULL,
    `answers` TEXT NOT NULL,
    `state` VARCHAR(8) NOT NULL DEFAULT \'waiting\',
    `by` INT NOT NULL DEFAULT 0,
    `decided` INT NOT NULL DEFAULT 0,
    `reply` VARCHAR(500) NOT NULL DEFAULT \'\',
    KEY `open` (`state`, `at`), KEY `whose` (`userid`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_app_votes` (
    `app` INT NOT NULL,
    `by` INT NOT NULL,
    `vote` TINYINT NOT NULL,
    `text` VARCHAR(300) NOT NULL DEFAULT \'\',
    `at` INT NOT NULL,
    PRIMARY KEY (`app`, `by`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
...array_map($opt, ['staff_apply_open', 'staff_apply_ask', 'staff_apply_level', 'staff_apply_days', 'staff_apply_clean', 'staff_apply_wait',
    'staff_mark', 'staff_hide_ok', 'staff_former', 'staff_frame', 'staff_page', 'staff_lounge', 'staff_keeps', 'staff_month', 'staff_boards',
    'staff_wage', 'staff_wage_case', 'staff_wage_ticket', 'staff_wage_hour', 'staff_wage_cap'])];
