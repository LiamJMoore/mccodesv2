<?php
// What residents pay on a buying order for a thing people make at the bench (engine/mods/ResidentOrders.php). It is filled in the next time their prices are worked out
return ['ALTER TABLE `v4_resident_prices` ADD COLUMN `made` INT UNSIGNED NOT NULL DEFAULT 0'];
