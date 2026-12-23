<?php
// Who a caller really is, when they are somebody the player dealt with: con:gant:proud, yard:marlow, home:sergeant:Penhallow, res:123.
// Empty for somebody made up, and for everybody who was already waiting
return ["ALTER TABLE `v4_callers` ADD COLUMN `who` VARCHAR(60) NOT NULL DEFAULT ''"];
