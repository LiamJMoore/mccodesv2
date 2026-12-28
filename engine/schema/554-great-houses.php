<?php
// The great houses, above everything the estate agent had (MCC_GREAT_HOUSE in engine/mods/Estate.php). A price may go past two billion now. A new game gets them with the rest of the city
// (engine/world/more/cities.php), so they are added here only where the city has been built, and never where a game owner has a house of that name or that size.
return [
"ALTER TABLE `houses` MODIFY `hPRICE` BIGINT NOT NULL DEFAULT 0",
"INSERT INTO `houses` (`hNAME`, `hPRICE`, `hWILL`) SELECT `x`.`n`, `x`.`p`, `x`.`w` FROM (SELECT 'Skyline Triplex' AS `n`, 260000000 AS `p`, 5400 AS `w` UNION ALL SELECT 'Cliff House Over the Bay', 500000000, 5800 UNION ALL SELECT 'Marble Palace', 900000000, 6200 UNION ALL SELECT 'Superyacht With a Helicopter', 1500000000, 6600 UNION ALL SELECT 'Moated Chateau', 2500000000, 7000 UNION ALL SELECT 'Hollow Mountain', 4000000000, 7400 UNION ALL SELECT 'The Whole Tower', 8000000000, 7900 UNION ALL SELECT 'Next Door to Old Man Harrow', 20000000000, 8500) AS `x`
    WHERE EXISTS (SELECT 1 FROM (SELECT `hWILL` FROM `houses`) AS `a` WHERE `a`.`hWILL` > 1000)
    AND NOT EXISTS (SELECT 1 FROM (SELECT `hNAME`, `hWILL` FROM `houses`) AS `b` WHERE `b`.`hWILL` = `x`.`w` OR `b`.`hNAME` = `x`.`n`)",
];
