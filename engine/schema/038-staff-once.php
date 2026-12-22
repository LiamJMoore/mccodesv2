<?php
// when a mass payment, credit or mass mail was last made, so the same one is not made twice (staff_once in engine/StaffUi.php)
return ['CREATE TABLE IF NOT EXISTS `v4_staff_once` (
    `what` CHAR(32) NOT NULL PRIMARY KEY,
    `at` INT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1'];
