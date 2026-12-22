<?php
// Mail as conversations. A message deleted by one side is hidden for them here, so the other keeps their copy. (A new
// column on `mail` would break the pages that still insert into it by position.) Plus the indexes the people pages filter on.
return [
    'CREATE TABLE IF NOT EXISTS `v4_mail_hidden` (
        `userid` INT NOT NULL,
        `mail_id` INT NOT NULL,
        PRIMARY KEY (`userid`, `mail_id`),
        KEY `mail` (`mail_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1',
    'ALTER TABLE `mail` ADD INDEX `v4_got` (`mail_to`, `mail_from`, `mail_id`)',
    'ALTER TABLE `mail` ADD INDEX `v4_sent` (`mail_from`, `mail_to`, `mail_id`)',
    'ALTER TABLE `events` ADD INDEX `v4_mine` (`evUSER`, `evID`)',
    'ALTER TABLE `users` ADD INDEX `v4_name` (`username`)',
    'ALTER TABLE `users` ADD INDEX `v4_laston` (`laston`)',
];
