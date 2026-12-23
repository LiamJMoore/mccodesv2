<?php
// Cryptocurrency: invented coins, prices that move by themselves, and a wallet nobody can see into (engine/mods/Coins*.php).
return [
    // a price is hundred-thousandths of a dollar, an amount of a coin is ten-thousandths of one. `mood` is how jumpy it is just now, never which way it will jump
    "CREATE TABLE IF NOT EXISTS `v4_coins` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `symbol` VARCHAR(6) NOT NULL,
        `price` BIGINT UNSIGNED NOT NULL,
        `prev` BIGINT UNSIGNED NOT NULL,
        `start` BIGINT UNSIGNED NOT NULL,
        `mood` TINYINT UNSIGNED NOT NULL DEFAULT 1,
        `state` VARCHAR(6) NOT NULL DEFAULT 'live',
        `launched` INT UNSIGNED NOT NULL DEFAULT 0,
        `ended` INT UNSIGNED NOT NULL DEFAULT 0,
        KEY `state` (`state`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // the exchange itself: one row, and whoever holds it moves the prices
    "CREATE TABLE IF NOT EXISTS `v4_coin_house` (
        `id` TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        `tick` INT UNSIGNED NOT NULL DEFAULT 0,
        `shut_until` INT UNSIGNED NOT NULL DEFAULT 0,
        `launch_at` INT UNSIGNED NOT NULL DEFAULT 0,
        `biggest` TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `qty` is on the exchange, `cold` in the player's own wallet; `cost` is what is still in all of it, coins on the way included
    "CREATE TABLE IF NOT EXISTS `v4_coin_held` (
        `userid` INT NOT NULL,
        `coin` INT UNSIGNED NOT NULL,
        `qty` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `cold` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `way` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `cost` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`userid`, `coin`),
        KEY `coin` (`coin`, `qty`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "CREATE TABLE IF NOT EXISTS `v4_coin_moves` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `coin` INT UNSIGNED NOT NULL,
        `qty` BIGINT UNSIGNED NOT NULL,
        `dest` VARCHAR(4) NOT NULL,
        `lands` INT UNSIGNED NOT NULL,
        KEY `userid` (`userid`),
        KEY `lands` (`lands`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // `words` is a hash: nobody can read a player's words back to them, staff included. `smith` is when the locksmith is done
    "CREATE TABLE IF NOT EXISTS `v4_coin_wallets` (
        `userid` INT NOT NULL PRIMARY KEY,
        `words` VARCHAR(255) NOT NULL,
        `opened` INT UNSIGNED NOT NULL,
        `wrong` TINYINT UNSIGNED NOT NULL DEFAULT 0,
        `wait` INT UNSIGNED NOT NULL DEFAULT 0,
        `smith` INT UNSIGNED NOT NULL DEFAULT 0
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // do: buy, sell or tell. It goes off when the price reaches `at_price` from the side it was on. `hit` is the price that set it off
    "CREATE TABLE IF NOT EXISTS `v4_coin_orders` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `userid` INT NOT NULL,
        `coin` INT UNSIGNED NOT NULL,
        `act` VARCHAR(4) NOT NULL,
        `up` TINYINT UNSIGNED NOT NULL,
        `at_price` BIGINT UNSIGNED NOT NULL,
        `sum` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `made` INT UNSIGNED NOT NULL,
        `hit` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `userid` (`userid`),
        KEY `coin` (`coin`, `hit`, `up`, `at_price`),
        KEY `hit` (`hit`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // span in seconds: a quarter of an hour, two hours, eight hours
    "CREATE TABLE IF NOT EXISTS `v4_coin_candles` (
        `coin` INT UNSIGNED NOT NULL,
        `span` SMALLINT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `o` BIGINT UNSIGNED NOT NULL,
        `h` BIGINT UNSIGNED NOT NULL,
        `l` BIGINT UNSIGNED NOT NULL,
        `c` BIGINT UNSIGNED NOT NULL,
        PRIMARY KEY (`coin`, `span`, `at`),
        KEY `span` (`span`, `at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    // coin 0 is the exchange
    "CREATE TABLE IF NOT EXISTS `v4_coin_news` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `coin` INT UNSIGNED NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        `text` VARCHAR(240) NOT NULL,
        `was` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `now` BIGINT UNSIGNED NOT NULL DEFAULT 0,
        KEY `coin` (`coin`, `at`),
        KEY `at` (`at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1",
    "INSERT IGNORE INTO `v4_coin_house` (`id`, `biggest`) VALUES (1, '[]')",
    "INSERT INTO `settings` (`conf_name`, `conf_value`, `data_type`) SELECT 'engine_coin_due', '0', 'int' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `settings` WHERE `conf_name` = 'engine_coin_due')",
];
