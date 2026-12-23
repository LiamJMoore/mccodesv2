<?php
// What a company has made its own: every line it has launched, so that a thing outlives its season. The one on sale also travels in the company's `st`
return ["CREATE TABLE IF NOT EXISTS `v4_firm_lines` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    `firm` INT UNSIGNED NOT NULL,
    `owner` INT NOT NULL,
    `kind` VARCHAR(10) NOT NULL,
    `name` VARCHAR(30) NOT NULL,
    `parts` VARCHAR(80) NOT NULL DEFAULT '',
    `state` VARCHAR(8) NOT NULL DEFAULT 'sale',
    `day` INT NOT NULL DEFAULT 0,
    `off` INT NOT NULL DEFAULT 0,
    `fame` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `classic` TINYINT UNSIGNED NOT NULL DEFAULT 0,
    `made` BIGINT NOT NULL DEFAULT 0,
    `end` VARCHAR(160) NOT NULL DEFAULT '',
    KEY `of_firm` (`firm`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1"];
