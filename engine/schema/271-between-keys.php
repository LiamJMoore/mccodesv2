<?php
// A profile asks what has passed between two people (engine/mods/Between.php), so the records it asks are kept in that order too
return [
'ALTER TABLE `attacklogs` ADD INDEX `v4_pair` (`attacker`, `attacked`, `time`)',
'ALTER TABLE `cashxferlogs` ADD INDEX `v4_pair` (`cxFROM`, `cxTO`)',
'ALTER TABLE `crystalxferlogs` ADD INDEX `v4_pair` (`cxFROM`, `cxTO`)',
'ALTER TABLE `bankxferlogs` ADD INDEX `v4_pair` (`cxFROM`, `cxTO`)',
'ALTER TABLE `itemxferlogs` ADD INDEX `v4_pair` (`ixFROM`, `ixTO`)',
'ALTER TABLE `imbuylogs` ADD INDEX `v4_pair` (`imbADDER`, `imbBUYER`)',
];
