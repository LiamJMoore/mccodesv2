<?php
declare(strict_types=1);
/**
 * LMCodes: the engine every page of Harrow Cross runs on.
 *
 * It grew out of MCCodes v2, which is MIT-licensed: see LICENSE, and the notices kept in the files that came from it.
 *
 * v2 gave each page its own copy of the start-up code and built every SQL statement by hand. v3 keeps the game
 * exactly as players know it and puts one core underneath: one start-up path (engine/boot.php), database queries
 * with bound parameters (engine/DbPrepared.php), and one place for reading input and writing output safely
 * (engine/helpers.php). Pages move onto it one at a time; a page that has not moved yet still works.
 *
 * v4 finishes that move and makes the game act in place (engine/Play.php), with drawn city art (engine/Art.php).
 */
const MCC_ENGINE_NAME = 'LMCodes';
const MCC_ENGINE_VERSION = '4.0.0';
