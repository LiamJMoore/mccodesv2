<?php
// How many of a thing there are in the city, for iteminfo.php, without reading everybody's bag.
return [
    'ALTER TABLE `inventory` ADD INDEX `v4_item` (`inv_itemid`, `inv_qty`)',
];
