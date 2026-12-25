<?php
// The residents' story book, to be asked what it has about one of them (king_stories(), engine/mods/Kingmaker.php)
return ['ALTER TABLE `v4_resident_news` ADD KEY `king_a` (`a`, `at`), ADD KEY `king_b` (`b`, `at`)'];
