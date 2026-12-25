<?php
// Ten thousand residents: keys for the questions asked about them on pages and every minute, so that no answer goes through all of them (engine/mods/Residents.php)
return [
    'ALTER TABLE `v4_residents` ADD INDEX `lately` (`state`, `did_at`)',                 // who was up last
    'ALTER TABLE `v4_residents` ADD INDEX `busy` (`state`, `doing`, `did_at`)',          // who was in this place last
    'ALTER TABLE `v4_residents` ADD INDEX `newest` (`state`, `came`)',                   // who leaves first
    'ALTER TABLE `v4_residents` ADD INDEX `hates` (`rival`, `state`, `home`)',           // whose rival somebody is, and who has none yet
    'ALTER TABLE `users` ADD INDEX `v8_town` (`location`, `user_level`, `level`)',       // who is in this city near this level
    'ALTER TABLE `gangs` ADD INDEX `v8_head` (`gangPRESIDENT`)',                       // whether somebody runs a gang
];
