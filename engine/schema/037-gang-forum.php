<?php
// what the gang and forum pages look things up by: a gang's applications, wars, surrender offers and past jobs; a forum's latest post
return [
    'ALTER TABLE `applications` ADD INDEX `v4_gang` (`appGANG`), ADD INDEX `v4_user` (`appUSER`)',
    'ALTER TABLE `gangwars` ADD INDEX `v4_declarer` (`warDECLARER`), ADD INDEX `v4_declared` (`warDECLARED`)',
    'ALTER TABLE `surrenders` ADD INDEX `v4_war` (`surWAR`), ADD INDEX `v4_to` (`surTO`)',
    'ALTER TABLE `oclogs` ADD INDEX `v4_gang` (`oclGANG`, `ocTIME`)',
    'ALTER TABLE `forum_posts` ADD INDEX `v4_forum` (`fp_forum_id`, `fp_time`)',
];
