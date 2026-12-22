<?php
return [
    // goods between companies. Whoever proposes has their side set aside at once: the goods if they sell, the money if they buy
    "CREATE TABLE IF NOT EXISTS `v4_firm_deals` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `seller` INT UNSIGNED NOT NULL,
        `buyer` INT UNSIGNED NOT NULL,
        `good` VARCHAR(10) NOT NULL,
        `qty` INT UNSIGNED NOT NULL,
        `total` BIGINT UNSIGNED NOT NULL,
        `by_seller` TINYINT UNSIGNED NOT NULL,
        `state` ENUM('open','done','off') NOT NULL DEFAULT 'open',
        `at` INT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        KEY `out` (`seller`, `state`),
        KEY `in` (`buyer`, `state`),
        KEY `ends` (`state`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // an offer for a whole company. The money is held here from the moment it is made. `seen` is what the buyer was shown
    "CREATE TABLE IF NOT EXISTS `v4_firm_offers` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `firm` INT UNSIGNED NOT NULL,
        `buyer` INT NOT NULL,
        `amount` BIGINT UNSIGNED NOT NULL,
        `seen` INT UNSIGNED NOT NULL,
        `state` ENUM('open','taken','back') NOT NULL DEFAULT 'open',
        `at` INT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        KEY `on_firm` (`firm`, `state`),
        KEY `by_buyer` (`buyer`, `state`),
        KEY `ends` (`state`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the sea chart. `size` and `pressure` are what is really there and are never shown. `opens` is when sealed bids are read
    "CREATE TABLE IF NOT EXISTS `v4_firm_plots` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `spot` TINYINT UNSIGNED NOT NULL,
        `name` VARCHAR(30) NOT NULL,
        `size` INT UNSIGNED NOT NULL,
        `pressure` TINYINT UNSIGNED NOT NULL,
        `depth` TINYINT UNSIGNED NOT NULL,
        `word` VARCHAR(5) NOT NULL,
        `state` ENUM('open','leased','drilled') NOT NULL DEFAULT 'open',
        `firm` INT UNSIGNED NOT NULL DEFAULT 0,
        `opens` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `chart` (`state`, `opens`),
        KEY `held` (`firm`, `state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_bids` (
        `plot` INT UNSIGNED NOT NULL,
        `firm` INT UNSIGNED NOT NULL,
        `amount` BIGINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`plot`, `firm`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_surveys` (
        `firm` INT UNSIGNED NOT NULL,
        `plot` INT UNSIGNED NOT NULL,
        `reads` TINYINT UNSIGNED NOT NULL,
        `total` BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY (`firm`, `plot`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // leaning on a rival, between two that both play rough
    "CREATE TABLE IF NOT EXISTS `v4_firm_hits` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `by_firm` INT UNSIGNED NOT NULL,
        `on_firm` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `worked` TINYINT UNSIGNED NOT NULL,
        KEY `did` (`by_firm`, `at`),
        KEY `had` (`on_firm`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_firm_guards` (
        `by_firm` INT UNSIGNED NOT NULL,
        `on_firm` INT UNSIGNED NOT NULL,
        `price` BIGINT UNSIGNED NOT NULL,
        `until` INT UNSIGNED NOT NULL,
        PRIMARY KEY (`by_firm`, `on_firm`),
        KEY `offered` (`on_firm`, `until`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
];
