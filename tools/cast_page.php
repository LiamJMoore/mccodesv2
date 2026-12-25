<?php
declare(strict_types=1);
/** LMCodes: engine/cast_page.php by its other name, for whoever works on the game. tools/ is not put on the site, so the real one is not in here. Of no use over the web: this one turns such a request away, and so does that. */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/engine/cast_page.php';
