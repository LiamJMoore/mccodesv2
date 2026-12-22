<?php
// staff: work done and hours on duty, what was paid for it, votes for the member of the month, and what they have been given to keep.
$opt = fn (string $name): string => "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT '{$name}', '', 'string' FROM DUAL
 WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = '{$name}')";
return ['CREATE TABLE IF NOT EXISTS `v4_staff_work` (
    `what` VARCHAR(32) NOT NULL PRIMARY KEY,
    `by` INT NOT NULL,
    `kind` VARCHAR(8) NOT NULL,
    `at` INT NOT NULL,
    KEY `who` (`by`, `at`), KEY `lately` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_hours` (
    `userid` INT NOT NULL,
    `day` DATE NOT NULL,
    `seconds` INT NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `day`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_wages` (
    `week` CHAR(10) NOT NULL,
    `userid` INT NOT NULL,
    `amount` INT NOT NULL,
    `work` VARCHAR(120) NOT NULL DEFAULT \'\',
    PRIMARY KEY (`week`, `userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_votes` (
    `month` CHAR(7) NOT NULL,
    `voter` INT NOT NULL,
    `userid` INT NOT NULL,
    PRIMARY KEY (`month`, `voter`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
'CREATE TABLE IF NOT EXISTS `v4_staff_awards` (
    `month` CHAR(7) NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL,
    `votes` INT NOT NULL,
    KEY `whose` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1',
$opt('engine_staff_week'), $opt('engine_staff_month')];
