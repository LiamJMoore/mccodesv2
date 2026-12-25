<?php
declare(strict_types=1);
/**
 * LMCodes: engine/cast_page.php for a host that lets no PHP start another. The game asks its own web server for a page for one of the Twelve here (cast_door(), engine/mods/CastPlay.php).
 *
 * It opens nothing for anybody else: what is asked has to be signed with the code and the database's password in config.php, less than a minute ago. Whatever is not gets an empty 404.
 */
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($_POST['ask'] ?? null)) {
    http_response_code(404);
    exit;
}
const MCC_CAST_DOOR = true;
require __DIR__ . '/engine/cast_page.php';
