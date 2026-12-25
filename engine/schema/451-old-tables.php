<?php
declare(strict_types=1);
/**
 * Games first installed on very old MCCodes may still keep these as MyISAM, which cannot undo a half-finished change: a day's
 * job that was cut short would be done twice (crons/CronHandler.php). Tables that are InnoDB already are left alone.
 */
return ['@innodb userstats fedjail cron_times'];
