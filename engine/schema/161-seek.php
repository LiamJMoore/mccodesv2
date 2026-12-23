<?php
// Everything the player search sifts by that does not change from minute to minute, in one key: a hundred thousand names are read without opening a row
return [
'ALTER TABLE `users` ADD INDEX `v5_seek` (`user_level`, `level`, `location`, `gang`, `username`)',
];
