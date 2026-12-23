<?php
// Where a thing came from is looked up when somebody makes it theirs: the last time this player got one of these
return ["ALTER TABLE `itembuylogs` ADD KEY `gear_buyer` (`ibUSER`, `ibITEM`)",
    "ALTER TABLE `imbuylogs` ADD KEY `gear_buyer` (`imbBUYER`, `imbITEM`)",
    "ALTER TABLE `itemxferlogs` ADD KEY `gear_got` (`ixTO`, `ixITEM`)"];
