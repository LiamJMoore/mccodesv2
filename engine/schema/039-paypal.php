<?php
declare(strict_types=1);

/** Every PayPal payment credited, keyed by PayPal's own transaction id, so the database itself refuses a second one. */
return ["CREATE TABLE IF NOT EXISTS `v4_paypal` (
          `txn` VARCHAR(64) NOT NULL PRIMARY KEY,
          `userid` INT NOT NULL,
          `kind` CHAR(2) NOT NULL,
          `pack` INT NOT NULL,
          `amount` VARCHAR(12) NOT NULL,
          `at` INT NOT NULL,
          KEY `player` (`userid`, `at`)
      ) ENGINE=InnoDB"];
