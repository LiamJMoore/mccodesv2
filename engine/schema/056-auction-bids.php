<?php
return [
    // every bid that stood, so a lot can show the fight for it. The money is on v3_auctions; this is only the story
    'CREATE TABLE IF NOT EXISTS `v4_auction_bids` (
        `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        `auction` INT NOT NULL,
        `bidder` INT NOT NULL,
        `amount` BIGINT NOT NULL,
        `at` INT UNSIGNED NOT NULL,
        KEY `lot` (`auction`, `id`),
        KEY `at` (`at`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
];
