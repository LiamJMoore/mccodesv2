<?php
// The jobs the city's own people drew (engine/drafts/city.php), so that there is something on the board on the first day
require_once dirname(__DIR__) . '/mods/DraftsNight.php';
require_once dirname(__DIR__) . '/mods/Drafts.php';
$hex = fn (string $s): string => $s === '' ? "''" : '0x' . bin2hex($s);
return array_map(fn (string $key, array $d): string => 'INSERT IGNORE INTO `v4_drafts` (`city`, `name`, `note`, `plan`, `hash`, `state`, `grade`, `points`, `proof`, `made`, `out_at`) VALUES ('
    . "{$hex($key)}, {$hex($d['name'])}, {$hex($d['note'])}, {$hex($plan = draft_write($d['plan']))}, {$hex(md5($plan))}, 'out', {$d['grade']}, " . draft_points($d['plan']) . ", {$hex($d['run'])}, UNIX_TIMESTAMP(), UNIX_TIMESTAMP())", array_keys(draft_city()), draft_city());
