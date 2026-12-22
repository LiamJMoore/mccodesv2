<?php
// Fights that were under way in the old, session-held form cannot be resumed: let everybody out of them, at no cost.
return ['UPDATE `users` SET `attacking` = 0 WHERE `attacking` <> 0'];
