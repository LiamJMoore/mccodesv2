<?php
// What people in shops and streets have said to a player about what they had on, so that nobody hears the same remark twice in a week
return ["CREATE TABLE IF NOT EXISTS `v4_gear_heard` (
    `userid` INT NOT NULL,
    `line` VARCHAR(16) NOT NULL,
    `at` INT NOT NULL,
    PRIMARY KEY (`userid`, `line`),
    KEY `old` (`at`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
