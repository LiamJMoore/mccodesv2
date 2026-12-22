<?php
// where each player is in the story, what their counters read when the chapter began, and what they chose
return ['CREATE TABLE IF NOT EXISTS `v4_story` (
    `userid` INT NOT NULL PRIMARY KEY,
    `chapter` TINYINT NOT NULL DEFAULT 1,
    `began` INT UNSIGNED NOT NULL,
    `base` TEXT NOT NULL,
    `choices` VARCHAR(255) NOT NULL DEFAULT \'{}\',
    `finished` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
