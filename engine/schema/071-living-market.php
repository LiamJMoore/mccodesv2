<?php
// How far players have pushed each price in each city, and when: it fades by itself, so there is nothing to tidy
return ['CREATE TABLE IF NOT EXISTS `v4_market` (
    `city` INT NOT NULL,
    `good` VARCHAR(10) NOT NULL,
    `push` DOUBLE NOT NULL DEFAULT 0,
    `at` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`city`, `good`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
