<?php
// The first story, played: the part of each chapter that a player has a say in. A row for each chapter begun: the lines pressed so
// far (`trail`: [[scene, line, whether it came off]...]), the scene that is waiting (`node`), and what it left behind (`marks`).
return ["CREATE TABLE IF NOT EXISTS `v4_story_moments` (
    `userid` INT NOT NULL,
    `chapter` TINYINT UNSIGNED NOT NULL,
    `node` VARCHAR(20) NOT NULL DEFAULT 'start',
    `trail` VARCHAR(600) NOT NULL DEFAULT '[]',
    `marks` VARCHAR(255) NOT NULL DEFAULT '{}',
    `at` INT UNSIGNED NOT NULL,
    `over` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY (`userid`, `chapter`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
