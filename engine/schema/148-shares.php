<?php
// The exchange with some depth to it: twelve more companies, dividends, days, orders, and news (engine/mods/Shares*.php).
return [
    // `trade` is a key of MCC_SHARE_TRADES, `yield` the weekly dividend in hundredths of a percent, `traded` what players have moved since the last tick
    "ALTER TABLE `v3_stocks` ADD COLUMN `trade` VARCHAR(8) NOT NULL DEFAULT '', ADD COLUMN `yield` SMALLINT UNSIGNED NOT NULL DEFAULT 35, ADD COLUMN `traded` INT UNSIGNED NOT NULL DEFAULT 0",
    "INSERT IGNORE INTO `v3_stocks` (`symbol`, `name`, `price`, `prev`, `base`, `swing`) VALUES ('RIVT', 'Rivet & Rowe Shipyard', 440, 440, 440, 24), ('COAL', 'Blackdamp Collieries', 95, 95, 95, 32),
        ('CABA', 'Velvet Curtain Theatres', 180, 180, 180, 38), ('FIZZ', 'Quill Table Waters', 75, 75, 75, 28), ('TILL', 'Merchant & Moth Bank', 960, 960, 960, 18), ('SURE', 'Long Odds Insurance', 370, 370, 370, 26),
        ('TRAM', 'United Tram & Omnibus', 230, 230, 230, 16), ('WING', 'Kestrel Air Lines', 610, 610, 610, 42), ('FUEL', 'Amberline Oil', 540, 540, 540, 36), ('CURE', 'Saint Odile Laboratories', 1150, 1150, 1150, 40),
        ('SOAP', 'Whitcombe Soap', 140, 140, 140, 14), ('PRSS', 'Lamplight Press', 285, 285, 285, 22)",
    "UPDATE `v3_stocks` SET `trade` = CASE WHEN `symbol` IN ('BRIX', 'DOCK', 'RIVT', 'COAL') THEN 'dock' WHEN `symbol` IN ('NEON', 'SMOK', 'CABA', 'FIZZ') THEN 'night' WHEN `symbol` IN ('PAWN', 'VLT', 'TILL', 'SURE') THEN 'money'
        WHEN `symbol` IN ('RUSH', 'TRAM', 'WING', 'FUEL') THEN 'road' ELSE 'body' END,
        `yield` = CASE WHEN `swing` <= 20 THEN 55 WHEN `swing` <= 30 THEN 40 ELSE 22 END WHERE `trade` = ''",
    "ALTER TABLE `v3_stock_history` ADD COLUMN `vol` INT UNSIGNED NOT NULL DEFAULT 0",
    // `due` dividends not collected, `got` those that were, `made` what sales have brought or cost, `big_since` when the holding became a big one
    "ALTER TABLE `v3_stock_holdings` ADD COLUMN `due` BIGINT NOT NULL DEFAULT 0, ADD COLUMN `got` BIGINT NOT NULL DEFAULT 0, ADD COLUMN `made` BIGINT NOT NULL DEFAULT 0, ADD COLUMN `big_since` INT UNSIGNED NOT NULL DEFAULT 0, ADD KEY `v4_stock` (`stock`)",
    "UPDATE `v3_stock_holdings` SET `big_since` = UNIX_TIMESTAMP() WHERE `shares` > 0",
    // a line a day for each company; company 0 is the index. `day` is days since 1970
    "CREATE TABLE IF NOT EXISTS `v4_share_days` (
        `stock` INT NOT NULL,
        `day` INT NOT NULL,
        `open` INT NOT NULL,
        `high` INT NOT NULL,
        `low` INT NOT NULL,
        `close` INT NOT NULL,
        `vol` BIGINT NOT NULL DEFAULT 0,
        PRIMARY KEY (`stock`, `day`),
        KEY `day` (`day`)
    ) ENGINE=InnoDB",
    "CREATE TABLE IF NOT EXISTS `v4_share_news` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `stock` INT NOT NULL,
        `at` INT NOT NULL,
        `kind` VARCHAR(5) NOT NULL,
        `was` INT NOT NULL,
        `now` INT NOT NULL,
        `n` INT NOT NULL DEFAULT 0,
        KEY `stock` (`stock`, `at`)
    ) ENGINE=InnoDB",
    // `kind`: buy and stop wait for the price to come down to `price`, sell for it to go up; up and down only send word
    "CREATE TABLE IF NOT EXISTS `v4_share_orders` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `stock` INT NOT NULL,
        `kind` VARCHAR(4) NOT NULL,
        `shares` INT NOT NULL DEFAULT 0,
        `price` INT NOT NULL,
        `purse` VARCHAR(9) NOT NULL DEFAULT 'money',
        `until` INT UNSIGNED NOT NULL,
        KEY `userid` (`userid`),
        KEY `stock` (`stock`)
    ) ENGINE=InnoDB",
];
