<?php
// Landmarks: how each player stands with each one, the marks of the week, and what a place itself remembers (engine/mods/Landmarks.php)
return [
"CREATE TABLE IF NOT EXISTS `v4_landmarks` (
    `userid` INT NOT NULL,
    `city` INT NOT NULL,
    `first` INT NOT NULL DEFAULT 0,
    `uses` INT NOT NULL DEFAULT 0,
    `ready` INT NOT NULL DEFAULT 0,
    `state` VARCHAR(2000) NOT NULL DEFAULT '',
    PRIMARY KEY (`userid`, `city`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_landmark_marks` (
    `city` INT NOT NULL,
    `week` INT NOT NULL,
    `userid` INT NOT NULL,
    `best` INT NOT NULL DEFAULT 0,
    `tries` TINYINT NOT NULL DEFAULT 0,
    `beat` TINYINT NOT NULL DEFAULT 0,
    `run` VARCHAR(255) NOT NULL DEFAULT '',
    PRIMARY KEY (`city`, `week`, `userid`),
    KEY `top` (`city`, `week`, `best`),
    KEY `userid` (`userid`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
"CREATE TABLE IF NOT EXISTS `v4_landmark_places` (
    `city` INT NOT NULL PRIMARY KEY,
    `userid` INT NOT NULL DEFAULT 0,
    `line` TINYINT NOT NULL DEFAULT 0,
    `price` INT NOT NULL DEFAULT 0,
    `at` INT NOT NULL DEFAULT 0,
    `total` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
